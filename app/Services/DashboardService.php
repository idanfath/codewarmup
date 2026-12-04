<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Models\Problem;
use App\Models\User;
use Carbon\CarbonImmutable;

class DashboardService
{
    private const WEEK_LABELS = ['S', 'S', 'R', 'K', 'J', 'S', 'M'];

    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user, bool $demo = false): array
    {
        $today = $user->localToday();
        $firstName = explode(' ', trim($user->name))[0] ?: $user->name;

        return $demo
            ? $this->demo($firstName, $today)
            : $this->real($user, $firstName, $today);
    }

    /**
     * @return array<string, mixed>
     */
    private function real(User $user, string $firstName, CarbonImmutable $today): array
    {
        $doneDays = $this->finishedDaysThisWeek($user, $today);
        $todayIndex = $today->dayOfWeekIso - 1;
        $statuses = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $today->startOfWeek()->addDays($i)->toDateString();
            $statuses[] = match (true) {
                isset($doneDays[$date]) => 'done',
                $i < $todayIndex => 'missed',
                $i === $todayIndex => 'today',
                default => 'upcoming',
            };
        }

        $finished = $user->attempts()->whereIn('status', [AttemptStatus::Passed, AttemptStatus::GaveUp]);
        $average = (clone $finished)->avg('score');

        return [
            'firstName' => $firstName,
            'today' => $today->toDateString(),
            'streak' => [
                'current' => $this->currentStreak($user, $today),
                'todayDone' => isset($doneDays[$today->toDateString()]),
                'week' => $this->week($today, $statuses),
            ],
            'stats' => [
                'solved' => $user->attempts()->where('status', AttemptStatus::Passed)->distinct()->count('problem_id'),
                'averageScore' => $average === null ? null : (int) round((float) $average),
            ],
            'continueAttempt' => $this->continueAttempt($user),
            'recentProblems' => $this->recentProblems($user),
            'activeGeneration' => $this->activeGeneration($user),
        ];
    }

    /**
     * The generation still in progress, which blocks a new one (F-17).
     *
     * @return array{url: string, status: string}|null
     */
    private function activeGeneration(User $user): ?array
    {
        $generation = $user->generationJobs()->active()->first();
        $generation?->expireIfLate();

        return $generation?->status->isActive()
            ? ['url' => route('app.generations.show', $generation), 'status' => $generation->status->value]
            : null;
    }

    /**
     * The stored streak is only bumped when an attempt finishes, so it is
     * stale (really 0) once a whole day has passed without one.
     */
    private function currentStreak(User $user, CarbonImmutable $today): int
    {
        $last = $user->last_streak_date?->toDateString();

        return in_array($last, [$today->toDateString(), $today->subDay()->toDateString()], true)
            ? $user->current_streak
            : 0;
    }

    /**
     * Local dates (this week) on which at least one attempt finished.
     *
     * @return array<string, true>
     */
    private function finishedDaysThisWeek(User $user, CarbonImmutable $today): array
    {
        $timezone = $today->getTimezone();
        $monday = $today->startOfWeek();

        return $user->attempts()
            ->whereNotNull('finished_at')
            ->whereBetween('finished_at', [$monday->utc(), $monday->addWeek()->utc()])
            ->pluck('finished_at')
            ->mapWithKeys(fn ($at): array => [$at->copy()->setTimezone($timezone)->toDateString() => true])
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function continueAttempt(User $user): ?array
    {
        $attempt = $user->attempts()->running()->with('problem:id,title,topics,difficulty')->first();

        if (! $attempt) {
            return null;
        }

        $last = $attempt->snapshots()->reorder('number', 'desc')->first(['passed_tests', 'total_tests', 'test_results']);
        $total = $last?->total_tests ?? $attempt->problem->testCases()->count();

        return [
            'title' => $attempt->problem->title,
            'topic' => $attempt->problem->topics[0] ?? '',
            'difficulty' => $attempt->problem->difficulty->value,
            'passed' => $last?->passed_tests ?? 0,
            'total' => $total,
            'tests' => $last
                ? array_map(fn (array $result): string => $result['verdict'] === 'passed' ? 'passed' : 'failed', $last->test_results)
                : array_fill(0, $total, 'pending'),
            'submitCount' => $attempt->snapshots()->count(),
            'startedAt' => $attempt->started_at->toISOString(),
            'url' => route('app.attempts.show', $attempt),
        ];
    }

    /**
     * Up to five problems worked on most recently, each with its latest
     * attempt.
     *
     * @return list<array<string, mixed>>
     */
    private function recentProblems(User $user): array
    {
        return $user->problems()
            ->whereHas('attempts')
            ->withCount('attempts')
            ->withMax('attempts', 'started_at')
            ->orderByDesc('attempts_max_started_at')
            ->limit(5)
            ->get(['id', 'title', 'topics', 'difficulty'])
            ->map(function (Problem $problem): array {
                $latest = $problem->attempts()->latest('number')->first(['id', 'status', 'score']);

                return [
                    'id' => $problem->id,
                    'title' => $problem->title,
                    'topic' => $problem->topics[0] ?? '',
                    'difficulty' => $problem->difficulty->value,
                    'attemptCount' => $problem->attempts_count,
                    'status' => $latest->status->value,
                    'score' => $latest->score,
                    'url' => route('app.attempts.show', $latest),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Sample data from the Figma frames, for local review only.
     *
     * @return array<string, mixed>
     */
    private function demo(string $firstName, CarbonImmutable $today): array
    {
        $url = route('app.problems.index');

        return [
            'firstName' => $firstName,
            'today' => $today->toDateString(),
            'streak' => [
                'current' => 5,
                'todayDone' => false,
                'week' => $this->week($today, array_map(
                    fn (int $i): string => $i < $today->dayOfWeekIso - 1 ? 'done' : ($i === $today->dayOfWeekIso - 1 ? 'today' : 'upcoming'),
                    range(0, 6),
                )),
            ],
            'stats' => ['solved' => 12, 'averageScore' => 74],
            'activeGeneration' => null,
            'continueAttempt' => [
                'title' => 'BFS Grid Terpendek',
                'topic' => 'Graph',
                'difficulty' => 'medium',
                'passed' => 5,
                'total' => 8,
                'tests' => ['passed', 'passed', 'passed', 'passed', 'passed', 'failed', 'failed', 'pending'],
                'submitCount' => 2,
                'startedAt' => now()->subMinutes(14)->toISOString(),
                'url' => $url,
            ],
            'recentProblems' => [
                ['id' => 1, 'title' => 'Hapus Node Bernilai X', 'topic' => 'Linked list', 'difficulty' => 'easy', 'attemptCount' => 2, 'status' => 'passed', 'score' => 78, 'url' => $url],
                ['id' => 2, 'title' => 'Stack Kurung Seimbang', 'topic' => 'Stack', 'difficulty' => 'medium', 'attemptCount' => 1, 'status' => 'gave_up', 'score' => 20, 'url' => $url],
                ['id' => 3, 'title' => 'BFS Grid Terpendek', 'topic' => 'Graph', 'difficulty' => 'medium', 'attemptCount' => 1, 'status' => 'running', 'score' => null, 'url' => $url],
            ],
        ];
    }

    /**
     * @param  list<string>  $statuses
     * @return list<array{date: string, label: string, status: string}>
     */
    private function week(CarbonImmutable $today, array $statuses): array
    {
        $monday = $today->startOfWeek();

        return array_map(fn (int $i): array => [
            'date' => $monday->addDays($i)->toDateString(),
            'label' => self::WEEK_LABELS[$i],
            'status' => $statuses[$i],
        ], range(0, 6));
    }
}
