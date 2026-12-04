<?php

namespace App\Services\Generation;

use App\Enums\GenerationStatus;
use App\Enums\GenerationStep;
use App\Models\GenerationJob;
use Laravel\Ai\Files\Image;

/**
 * State of one agent run, shared by its tools and step middleware: what was
 * submitted, whether the agent asked the user, and the images it asked to see.
 */
class GenerationRun
{
    public ?ProblemDraft $passedDraft = null;

    public ?DraftValidation $passedValidation = null;

    /** Set when the sandbox could not be reached; the SDK turns tool exceptions into text, so it is carried here. */
    public bool $runnerUnavailable = false;

    /** Set by decline_request: the reason shown to the user. */
    public ?string $declineReason = null;

    /** @var list<array{label: string, image: Image}> Requested by view_material, not yet shown. */
    public array $pendingImages = [];

    public function __construct(public readonly GenerationJob $job) {}

    public function passed(): bool
    {
        return $this->passedDraft !== null;
    }

    public function asked(): bool
    {
        return $this->job->questions !== null && $this->job->answers === null;
    }

    public function submissionsLeft(): int
    {
        return max(0, (int) config('ai.generation.max_submissions') - $this->job->submissions);
    }

    /**
     * Nothing more for the model to do: a draft passed, the user was asked,
     * the submissions ran out, the sandbox is down, the agent declined, or
     * the user cancelled.
     */
    public function finished(): bool
    {
        return $this->passed() || $this->asked() || $this->submissionsLeft() === 0 || $this->runnerUnavailable
            || $this->declineReason !== null || $this->cancelled();
    }

    /**
     * Whether the user cancelled the job meanwhile (read from the database,
     * since the cancel comes from another request).
     */
    public function cancelled(): bool
    {
        return GenerationJob::whereKey($this->job->id)->value('status') === GenerationStatus::Cancelled->value;
    }

    /**
     * Adds a progress step for the progress page; a repeat of the last step
     * is not added again.
     */
    public function progress(GenerationStep $step): void
    {
        $progress = $this->job->progress ?? [];

        if (($progress[array_key_last($progress) ?? -1]['step'] ?? null) === $step->value) {
            return;
        }

        $progress[] = ['step' => $step->value, 'at' => now()->toIso8601String()];
        $this->job->update(['progress' => $progress]);
    }
}
