<?php

namespace App\Services\Generation;

use App\Enums\GenerationStatus;
use App\Enums\GenerationStep;
use App\Models\GenerationJob;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Streaming\Events\ReasoningDelta;
use Laravel\Ai\Streaming\Events\ReasoningEnd;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\ToolInputStart;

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

    /** Longest thought summary kept, in characters. */
    public const THOUGHT_CHARS = 1500;

    /** Most activity entries kept; the oldest drop out first. */
    public const MAX_ACTIVITY = 200;

    /** Seconds between saves while a thought streams in. */
    private const THOUGHT_SAVE_INTERVAL = 1.0;

    /** @var list<array{kind: string, text: string, at: string, tone?: string}> */
    private array $activity;

    private bool $thinking = false;

    private float $savedAt = 0.0;

    public function __construct(public readonly GenerationJob $job)
    {
        $this->activity = $job->activity ?? [];
    }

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

    /**
     * Adds an action to the activity feed ("Membaca materi.pdf hal. 3–5").
     * tone "ok" or "fail" colours an outcome.
     */
    public function note(string $text, ?string $tone = null): void
    {
        $this->thinking = false;
        $this->append(['kind' => 'action', 'text' => $text] + ($tone !== null ? ['tone' => $tone] : []));
        $this->saveActivity();
    }

    /**
     * Feeds one event of the agent's stream into the activity feed: thought
     * summaries as they arrive, and a line when the model starts writing a
     * long tool input (the problem itself, or code to try).
     */
    public function record(StreamEvent $event): void
    {
        if ($event instanceof ReasoningDelta) {
            $this->think($event->delta);
        } elseif ($event instanceof ReasoningEnd) {
            $this->thinking = false;
            $this->saveActivity();
        } elseif ($event instanceof ToolInputStart) {
            match ($event->toolName) {
                'submit_problem' => $this->note('Menulis soal: pernyataan, solusi, test, dan hint'),
                'run_python' => $this->note('Menulis kode Python untuk dicoba'),
                default => null,
            };
        }
    }

    /**
     * Saves a thought still held back by the save interval; called when the
     * stream ends.
     */
    public function flushActivity(): void
    {
        $this->thinking = false;

        if ($this->activity !== ($this->job->activity ?? [])) {
            $this->saveActivity();
        }
    }

    private function think(string $delta): void
    {
        if ($delta === '') {
            return;
        }

        $last = array_key_last($this->activity);

        // Each summary Gemini streams opens with its own bold title: a new entry.
        $newSummary = str_starts_with(ltrim($delta), '**');

        if ($this->thinking && $last !== null && ! $newSummary) {
            $this->activity[$last]['text'] = mb_substr($this->activity[$last]['text'].$delta, 0, self::THOUGHT_CHARS);
        } else {
            $this->thinking = true;
            $this->append(['kind' => 'thought', 'text' => mb_substr(ltrim($delta), 0, self::THOUGHT_CHARS)]);
        }

        if (microtime(true) - $this->savedAt >= self::THOUGHT_SAVE_INTERVAL) {
            $this->saveActivity();
        }
    }

    /**
     * @param  array{kind: string, text: string, tone?: string}  $entry
     */
    private function append(array $entry): void
    {
        $this->activity[] = $entry + ['at' => now()->toIso8601String()];
        $this->activity = array_slice($this->activity, -self::MAX_ACTIVITY);
    }

    private function saveActivity(): void
    {
        $this->savedAt = microtime(true);
        $this->job->update(['activity' => $this->activity]);
    }
}
