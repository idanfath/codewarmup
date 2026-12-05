<?php

namespace App\Services\Generation;

use App\Enums\GenerationStatus;
use App\Enums\GenerationStep;
use App\Models\GenerationJob;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Streaming\Events\ProviderToolEvent;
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

    /** Characters of a thought summary read to find its title (never stored). */
    private const THOUGHT_CHARS = 400;

    /** Longest thought title shown. */
    private const TITLE_CHARS = 120;

    /** Longest search query shown in the feed. */
    private const SEARCH_QUERY_CHARS = 100;

    /** Most activity entries kept; the oldest drop out first. */
    public const MAX_ACTIVITY = 200;

    /** Seconds between saves while a thought streams in. */
    private const THOUGHT_SAVE_INTERVAL = 1.0;

    /** @var list<array{kind: string, text: string, at: string, tone?: string, round?: int}> */
    private array $activity;

    private bool $thinking = false;

    /** The start of the thought summary streaming in, kept only to read its title. */
    private string $thought = '';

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
     * Adds a line to the activity feed and returns its position, so a line
     * like "Menjalankan kode Python" can be replaced by its outcome.
     * kind picks the icon: read, view, run, write, validate, ask, language, search.
     * tone "ok" or "fail" colours an outcome. extra adds fields, like the
     * question round an "ask" line points at.
     *
     * @param  array<string, mixed>  $extra
     */
    public function note(string $kind, string $text, ?string $tone = null, array $extra = []): int
    {
        $this->thinking = false;
        $this->append(['kind' => $kind, 'text' => $text] + ($tone !== null ? ['tone' => $tone] : []) + $extra);
        $this->saveActivity();

        return array_key_last($this->activity);
    }

    /**
     * Replaces a line added by note() with its outcome. A line that dropped
     * out of the feed meanwhile is added again instead.
     */
    public function finish(int $position, string $kind, string $text, ?string $tone = null): void
    {
        if (($this->activity[$position]['kind'] ?? null) !== $kind) {
            $this->note($kind, $text, $tone);

            return;
        }

        $this->activity[$position] = ['kind' => $kind, 'text' => $text] + ($tone !== null ? ['tone' => $tone] : [])
            + ['at' => $this->activity[$position]['at']];
        $this->saveActivity();
    }

    /**
     * Feeds one event of the agent's stream into the activity feed: the
     * titles of its thought summaries, a line when the model starts writing
     * the problem (a long tool input), and a line per web search.
     */
    public function record(StreamEvent $event): void
    {
        if ($event instanceof ReasoningDelta) {
            $this->think($event->delta);
        } elseif ($event instanceof ReasoningEnd) {
            $this->thinking = false;
            $this->saveActivity();
        } elseif ($event instanceof ToolInputStart && $event->toolName === 'submit_problem') {
            $this->note('write', 'Menulis soal: pernyataan, solusi, test, dan hint');
        } elseif ($event instanceof ProviderToolEvent && $event->type === 'google_search' && $event->status === 'completed') {
            $this->noteSearch($event->data['arguments']['queries'] ?? []);
        }
    }

    /**
     * One line per Google search the model runs (Gemini runs it, not our
     * code), with the queries it sent.
     *
     * @param  array<int, mixed>  $queries
     */
    private function noteSearch(array $queries): void
    {
        $quoted = collect($queries)
            ->filter(fn (mixed $query): bool => is_string($query) && trim($query) !== '')
            ->map(fn (string $query): string => '"'.mb_substr(trim($query), 0, self::SEARCH_QUERY_CHARS).'"');

        $this->note('search', $quoted->isEmpty() ? 'Mencari di web' : 'Mencari di web: '.$quoted->implode(', '));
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

    /**
     * Only the title of each thought summary is kept ("Analyzing Collision
     * Probabilities"): the body can give away the solution, and the feed
     * reaches the browser.
     */
    private function think(string $delta): void
    {
        if ($delta === '') {
            return;
        }

        // Each summary Gemini streams opens with its own bold title: a new entry.
        if (! $this->thinking || str_starts_with(ltrim($delta), '**')) {
            $this->thinking = true;
            $this->thought = '';
            $this->append(['kind' => 'thought', 'text' => '']);
        }

        $this->thought = mb_substr($this->thought.$delta, 0, self::THOUGHT_CHARS);
        $title = preg_match('/^\s*\*\*(.+?)\*\*/s', $this->thought, $match) ? trim($match[1]) : '';
        $this->activity[array_key_last($this->activity)]['text'] = mb_substr($title, 0, self::TITLE_CHARS);

        if (microtime(true) - $this->savedAt >= self::THOUGHT_SAVE_INTERVAL) {
            $this->saveActivity();
        }
    }

    /**
     * @param  array{kind: string, text: string, tone?: string, round?: int}  $entry
     */
    private function append(array $entry): void
    {
        $this->activity[] = $entry + ['at' => now()->toIso8601String()];

        if (count($this->activity) > self::MAX_ACTIVITY) {
            $this->activity = array_values(array_slice($this->activity, -self::MAX_ACTIVITY));
        }
    }

    private function saveActivity(): void
    {
        $this->savedAt = microtime(true);
        $this->job->update(['activity' => $this->activity]);
    }
}
