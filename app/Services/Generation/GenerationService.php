<?php

namespace App\Services\Generation;

use App\Ai\Agents\ProblemGenerator;
use App\Enums\GenerationStatus;
use App\Enums\GenerationStep;
use App\Enums\NotificationTargetType;
use App\Models\GenerationJob;
use App\Models\Problem;
use App\Services\Attempts\AttemptAlreadyRunning;
use App\Services\Attempts\AttemptService;
use App\Services\Materials\MaterialStore;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Runs the generation agent for a job and settles the job: published,
 * waiting for answers, or failed (SRS 6.3, 6.4).
 */
class GenerationService
{
    /** failure_reason codes; the page shows its own message for each. */
    public const VALIDATION_FAILED = 'validation_failed';

    public const AGENT_STOPPED = 'agent_stopped';

    public const RUNNER_UNAVAILABLE = 'runner_unavailable';

    public const ERROR = 'error';

    /** The agent turned the request down; decline_reason says why. */
    public const DECLINED = 'declined';

    public function __construct(
        private readonly GenerationPrompt $prompts,
        private readonly AttemptService $attempts,
        private readonly MaterialStore $materials,
        private readonly NotificationService $notifications,
    ) {}

    public function run(GenerationJob $job): void
    {
        if (! in_array($job->status, [GenerationStatus::Queued, GenerationStatus::Running], true)) {
            return;
        }

        $job->update(['status' => GenerationStatus::Running, 'started_at' => $job->started_at ?? now()]);
        $run = new GenerationRun($job);

        try {
            if ($job->conversation_id === null && $job->materials->isNotEmpty()) {
                $run->progress(GenerationStep::ReadingMaterial);
                $this->materials->parse($job);
            }

            $this->prompt($run);
        } catch (Throwable $e) {
            report($e);
            $this->fail($job, self::ERROR);

            return;
        }

        // Cancelled while the agent ran: nothing is published.
        if ($run->cancelled()) {
            return;
        }

        match (true) {
            $run->runnerUnavailable => $this->fail($job, self::RUNNER_UNAVAILABLE),
            $run->declineReason !== null => $this->fail($job, self::DECLINED, $run->declineReason),
            $run->passed() => $this->publish($run),
            $run->asked() => $this->awaitAnswer($job),
            default => $this->fail($job, $run->submissionsLeft() === 0 ? self::VALIDATION_FAILED : self::AGENT_STOPPED),
        };
    }

    public function fail(GenerationJob $job, string $reason, ?string $declineReason = null): void
    {
        if ($job->fresh()?->status === GenerationStatus::Cancelled) {
            return;
        }

        $job->update([
            'status' => GenerationStatus::Failed,
            'failure_reason' => $reason,
            'decline_reason' => $declineReason,
            'finished_at' => now(),
        ]);
    }

    private function prompt(GenerationRun $run): void
    {
        $job = $run->job;
        $agent = new ProblemGenerator($run);

        if ($job->conversation_id === null) {
            $run->progress(GenerationStep::CheckingPrevious);
            $stream = $agent->forUser($job->user)->stream($this->prompts->first($job));
        } else {
            $stream = $agent->continue($job->conversation_id, as: $job->user)->stream($this->prompts->answers($job));
        }

        // Streamed so the progress page can show thoughts and actions as they happen.
        foreach ($stream as $event) {
            $run->record($event);
        }

        $run->flushActivity();

        if ($job->conversation_id === null) {
            $job->update(['conversation_id' => $stream->conversationId]);
        }
    }

    /**
     * Saves the problem with its tests and materials, closes the job, and
     * opens attempt 1 (SRS F-17: a finished generation starts the attempt).
     */
    private function publish(GenerationRun $run): void
    {
        $job = $run->job;
        $draft = $run->passedDraft;
        $validation = $run->passedValidation;
        $run->progress(GenerationStep::Publishing);

        $problem = DB::transaction(function () use ($job, $draft, $validation): Problem {
            $problem = $job->user->problems()->create([
                'title' => $draft->title,
                'difficulty' => $draft->difficulty,
                'topics' => $draft->topics,
                'idea_summary' => $draft->ideaSummary,
                'statement_md' => $draft->statementMd,
                'hints' => $draft->hints,
                'editorial_md' => $draft->editorialMd,
                'reference_solution' => $draft->referenceSolution,
                'brute_force_solution' => $draft->bruteForceSolution,
                'time_limit_ms' => $validation->timeLimitMs,
                'editor_language' => $draft->editorLanguage,
                'embedding' => $validation->embedding,
            ]);

            foreach ($validation->tests as $position => $test) {
                $problem->testCases()->create($test + ['position' => $position + 1]);
            }

            foreach ($job->materials as $material) {
                $problem->materials()->attach($material->id, [
                    'file_name' => $material->pivot->file_name,
                    'position' => $material->pivot->position,
                ]);
            }

            $job->update([
                'problem_id' => $problem->id,
                'status' => GenerationStatus::Succeeded,
                'finished_at' => now(),
            ]);

            return $problem;
        });

        try {
            $this->attempts->start($job->user, $problem);
        } catch (AttemptAlreadyRunning) {
            // F-17 keeps this from happening; the problem is still published.
        }
    }

    /**
     * Waits for the user's answer and tells them, since they may have left
     * the page while the agent worked (in-app notification plus a toast; the
     * toast is skipped on the generation page itself while it is in view).
     */
    private function awaitAnswer(GenerationJob $job): void
    {
        $job->update([
            'status' => GenerationStatus::AwaitingAnswer,
            'answer_deadline' => now()->addMinutes((int) config('ai.generation.question_ttl_minutes')),
        ]);

        $questions = collect($job->questions ?? [])->pluck('question')->filter();

        $this->notifications->send(
            title: 'AI punya pertanyaan untukmu',
            targetType: NotificationTargetType::User,
            createdBy: null,
            body: $questions->count() > 1
                ? $questions->first().' (+'.($questions->count() - 1).' pertanyaan lagi)'
                : $questions->first(),
            recipientIds: [$job->user_id],
            action_url: route('app.generations.show', $job),
            action_label: 'Jawab',
        );
    }
}
