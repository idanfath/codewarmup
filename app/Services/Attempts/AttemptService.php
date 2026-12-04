<?php

namespace App\Services\Attempts;

use App\Enums\AttemptStatus;
use App\Enums\ProgrammingLanguage;
use App\Models\Attempt;
use App\Models\Problem;
use App\Models\Snapshot;
use App\Models\User;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\Generation\GenerationInProgress;
use App\Services\Judging\Judge;
use App\Services\Judging\Judgement;
use App\Services\Scoring\ScoreCalculator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Everything that changes an attempt: start, autosave, submit, hints, give
 * up and finish (SRS F-07–F-11, F-15, F-17, F-20, F-21; 6.5). Once finished an
 * attempt is locked and every write here throws AttemptFinished.
 */
class AttemptService
{
    public function __construct(
        private readonly Judge $judge,
        private readonly ScoreCalculator $scores,
    ) {}

    /**
     * Opens the next attempt of a problem, starting from the starter code.
     *
     * @throws AttemptAlreadyRunning
     * @throws GenerationInProgress a generation counts as running too (F-17)
     */
    public function start(User $user, Problem $problem): Attempt
    {
        $running = $this->runningAttempt($user);

        if ($running) {
            throw new AttemptAlreadyRunning($running);
        }

        $generation = $user->generationJobs()->active()->first();
        $generation?->expireIfLate();

        if ($generation?->status->isActive()) {
            throw new GenerationInProgress($generation);
        }

        try {
            return DB::transaction(fn (): Attempt => $problem->attempts()->create([
                'user_id' => $user->id,
                'number' => ((int) $problem->attempts()->max('number')) + 1,
                'status' => AttemptStatus::Running,
                'language' => $problem->editor_language ?? $user->default_language ?? ProgrammingLanguage::defaultValue(),
                'started_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException $e) {
            // Two starts at once: the unique running_user_id index let one in.
            $running = $this->runningAttempt($user);

            throw $running ? new AttemptAlreadyRunning($running) : $e;
        }
    }

    public function runningAttempt(User $user): ?Attempt
    {
        return $user->attempts()->running()->first();
    }

    /**
     * Autosave: the code of one language, which also becomes the language
     * the attempt reopens in.
     */
    public function saveDraft(Attempt $attempt, ProgrammingLanguage $language, string $code): void
    {
        $this->ensureRunning($attempt);

        $attempt->update([
            'language' => $language,
            'drafts' => [...($attempt->drafts ?? []), $language->value => $code],
        ]);
    }

    /**
     * Judges the code on every test and stores a snapshot (F-07, F-10).
     * Code equal to the last submit is neither run nor stored again.
     *
     * @throws RunnerUnavailable nothing changes when the runner is down
     * @throws AttemptFinished
     */
    public function submit(Attempt $attempt, ProgrammingLanguage $language, string $code): SubmitOutcome
    {
        $this->ensureRunning($attempt);
        $this->saveDraft($attempt, $language, $code);

        $hash = Snapshot::hashCode($code);
        $last = $this->lastSnapshot($attempt);

        if ($last && $last->code_hash === $hash && $last->language === $language) {
            return new SubmitOutcome($last, unchanged: true, finished: false);
        }

        $problem = $attempt->problem;
        $judgement = $this->judge->judge($language, $code, $problem->testCases, $problem->time_limit_ms);

        return DB::transaction(function () use ($attempt, $language, $code, $hash, $judgement): SubmitOutcome {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $this->ensureRunning($attempt);

            $snapshot = $this->storeSnapshot($attempt, $language, $code, $hash, $judgement);

            if ($judgement->passedAll()) {
                $this->finish($attempt, passed: true);
            }

            return new SubmitOutcome($snapshot, unchanged: false, finished: $judgement->passedAll());
        });
    }

    /**
     * Opens the next hint in order (F-08) and returns its level (1-based).
     *
     * @throws AttemptFinished
     */
    public function openHint(Attempt $attempt): ?int
    {
        return DB::transaction(function () use ($attempt): ?int {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $this->ensureRunning($attempt);

            $level = $attempt->hintEvents()->count() + 1;

            if ($level > count($attempt->problem->hints)) {
                return null;
            }

            $attempt->hintEvents()->create([
                'level' => $level,
                'after_submits' => $attempt->snapshots()->count(),
            ]);

            return $level;
        });
    }

    /**
     * Menyerah (F-09). Needs no runner, so it works while the runner is down
     * (NF-09).
     *
     * @throws AttemptFinished
     */
    public function giveUp(Attempt $attempt): void
    {
        DB::transaction(function () use ($attempt): void {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $this->ensureRunning($attempt);

            $this->finish($attempt, passed: false);
        });
    }

    /** @throws AttemptFinished */
    private function ensureRunning(Attempt $attempt): void
    {
        if ($attempt->status->isFinished()) {
            throw new AttemptFinished;
        }
    }

    private function lastSnapshot(Attempt $attempt): ?Snapshot
    {
        return $attempt->snapshots()->reorder('number', 'desc')->first();
    }

    private function storeSnapshot(Attempt $attempt, ProgrammingLanguage $language, string $code, string $hash, Judgement $judgement): Snapshot
    {
        return $attempt->snapshots()->create([
            'number' => ((int) $attempt->snapshots()->max('number')) + 1,
            'language' => $language,
            'code' => $code,
            'code_hash' => $hash,
            'passed_tests' => $judgement->passedCount(),
            'total_tests' => $judgement->total(),
            'test_results' => $judgement->testResults(),
            'first_failure' => $judgement->firstFailure()?->detail(),
        ]);
    }

    /**
     * Scores the attempt once and locks it (F-11, F-20), then counts the day
     * for the streak (F-21). Runs inside the caller's transaction.
     */
    private function finish(Attempt $attempt, bool $passed): void
    {
        $snapshots = $attempt->snapshots()->get(['passed_tests', 'total_tests']);
        $totalTests = $attempt->problem->testCases()->count();

        $breakdown = $this->scores->calculate(
            passed: $passed,
            bestPassedTests: $snapshots->isEmpty() ? null : (int) $snapshots->max('passed_tests'),
            totalTests: max(1, $totalTests),
            hintsOpened: $attempt->hintEvents()->count(),
            failedSubmits: $snapshots->filter(fn (Snapshot $snapshot): bool => ! $snapshot->passedAll())->count(),
        );

        $attempt->update([
            'status' => $passed ? AttemptStatus::Passed : AttemptStatus::GaveUp,
            'score' => $breakdown->total,
            'score_breakdown' => $breakdown->toArray(),
            'finished_at' => now(),
        ]);

        $this->countStreakDay($attempt->user);
    }

    /**
     * A day counts once at least one attempt finishes on it, in the user's
     * time zone. Consecutive days add one; a gap starts over at one.
     */
    private function countStreakDay(User $user): void
    {
        $today = $user->localToday();
        // Compared as plain dates: the stored date has no time zone.
        $last = $user->last_streak_date?->toDateString();

        if ($last === $today->toDateString()) {
            return;
        }

        $user->forceFill([
            'current_streak' => $last === $today->subDay()->toDateString() ? $user->current_streak + 1 : 1,
            'last_streak_date' => $today->toDateString(),
        ])->save();
    }
}
