<?php

namespace App\Services\Attempts;

use App\Models\Attempt;
use App\Models\HintEvent;
use App\Models\Material;
use App\Models\Problem;
use App\Models\ReviewMessage;
use App\Models\Snapshot;
use App\Models\TestCase;
use App\Services\Judging\Judge;
use App\Services\Review\ReviewChatService;
use App\Services\Review\ReviewContext;

/**
 * Page props for the problem page and the review page. Solutions and hidden
 * test inputs are never part of them; only the samples and the first failed
 * test of a submit are (docs/design/attempt-spec.md).
 */
class AttemptPresenter
{
    public function __construct(private readonly ReviewChatService $chat) {}

    /**
     * @return array<string, mixed>
     */
    public function work(Attempt $attempt): array
    {
        $problem = $attempt->problem;
        $hints = $problem->hints;
        $lastSnapshot = $attempt->snapshots()->reorder('number', 'desc')->first();

        return [
            'problem' => [
                ...$this->problemHeader($problem),
                'statementMd' => $problem->statement_md,
                'timeLimitMs' => $problem->time_limit_ms,
                // The editor is locked to this language; the starter is the AI's input-reading code, if it passed.
                'language' => $problem->language->value,
                'starterCode' => $problem->starter_code,
                'hintCount' => count($hints),
                'samples' => $problem->testCases()
                    ->where('is_sample', true)
                    ->get(['position', 'input', 'expected_output'])
                    ->map(fn (TestCase $test): array => [
                        'position' => $test->position,
                        'input' => Judge::clip($test->input),
                        'output' => Judge::clip($test->expected_output),
                    ])->values(),
            ],
            'attempt' => [
                'id' => $attempt->id,
                'number' => $attempt->number,
                'language' => $attempt->language->value,
                'drafts' => (object) ($attempt->drafts ?? []),
                'startedAt' => $attempt->started_at->toISOString(),
                'submitCount' => $attempt->snapshots()->count(),
                'hints' => $attempt->hintEvents->map(fn (HintEvent $event): array => [
                    'level' => $event->level,
                    'text' => $hints[$event->level - 1] ?? '',
                ])->values(),
            ],
            'lastSubmit' => $lastSnapshot ? $this->submit($lastSnapshot, withCode: false) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function review(Attempt $attempt, ?Attempt $running): array
    {
        $problem = $attempt->problem;
        $hints = $problem->hints;

        return [
            'problem' => [
                ...$this->problemHeader($problem),
                'statementMd' => $problem->statement_md,
                'editorialMd' => $problem->editorial_md,
                'hintCount' => count($hints),
                'testCount' => $problem->testCases()->count(),
                // Part of the editorial (SRS: Pembahasan = explanation + reference solution).
                // Only sent once the attempt is over; the problem page never gets it.
                'referenceSolution' => [
                    'language' => $problem->language->value,
                    'code' => $problem->reference_solution,
                ],
                // The slow, obviously correct version: shows the step from brute force to the idea.
                'bruteForceSolution' => filled($problem->brute_force_solution) ? [
                    'language' => $problem->language->value,
                    'code' => $problem->brute_force_solution,
                ] : null,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'number' => $attempt->number,
                'status' => $attempt->status->value,
                'score' => $attempt->score,
                'breakdown' => $attempt->score_breakdown,
                'startedAt' => $attempt->started_at->toISOString(),
                'finishedAt' => $attempt->finished_at?->toISOString(),
            ],
            'submits' => $attempt->snapshots->map(fn (Snapshot $snapshot): array => $this->submit($snapshot, withCode: true))->values(),
            'hints' => $attempt->hintEvents->map(fn (HintEvent $event): array => [
                'level' => $event->level,
                'afterSubmits' => $event->after_submits,
                'at' => $event->created_at?->toISOString(),
                'text' => $hints[$event->level - 1] ?? '',
            ])->values(),
            // Ulangi soal is blocked while any attempt runs (F-17).
            'runningAttemptUrl' => $running ? route('app.attempts.show', $running) : null,
            'materials' => ReviewContext::materials($attempt)->map(fn (Material $material, int $number): array => [
                'number' => $number,
                'name' => $material->pivot->file_name,
                'kind' => $material->isPdf() ? 'pdf' : 'image',
                'pageCount' => max(1, $material->pageCount()),
                'url' => route('app.attempts.materials.show', [$attempt, $number]),
            ])->values(),
            'chat' => $this->chat($attempt),
        ];
    }

    /**
     * The AI review chat. A reply whose job died shows as failed, so the user
     * can ask for it again.
     *
     * @return array{messages: list<array<string, mixed>>, busy: bool, closed: array{reason: string}|null, quota: array{limit: int, left: int, nextAt: string|null, unlimited: bool, warnFrom: int, windowHours: int}}
     */
    public function chat(Attempt $attempt): array
    {
        $messages = $attempt->reviewMessages()->get()->map(fn (ReviewMessage $message): array => [
            'id' => $message->id,
            'role' => $message->role->value,
            'content' => $message->content,
            'thinking' => $message->thinking,
            'status' => $this->chat->hasFailed($message) ? 'failed' : $message->status->value,
            'suggestions' => $message->suggestions ?? [],
            'activity' => $message->activity ?? [],
            'notice' => $message->notice,
        ])->values()->all();

        return [
            'messages' => $messages,
            'busy' => $this->chat->isBusy($attempt),
            'closed' => $attempt->review_closed_at ? ['reason' => (string) $attempt->review_closed_reason] : null,
            'quota' => [
                ...$this->chat->quota($attempt->user),
                'warnFrom' => (int) config('ai.review.warn_from'),
                'windowHours' => (int) config('ai.review.window_hours'),
            ],
        ];
    }

    /**
     * @return array{id: int, title: string, difficulty: string, topics: list<string>, generationUrl: string|null}
     */
    private function problemHeader(Problem $problem): array
    {
        $generation = $problem->generationJob()->first(['id']);

        return [
            'id' => $problem->id,
            'title' => $problem->title,
            'difficulty' => $problem->difficulty->value,
            'topics' => array_values($problem->topics),
            // The generation page stays reachable after the attempt starts.
            'generationUrl' => $generation ? route('app.generations.show', $generation) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function submit(Snapshot $snapshot, bool $withCode): array
    {
        return [
            'number' => $snapshot->number,
            'language' => $snapshot->language->value,
            'passed' => $snapshot->passed_tests,
            'total' => $snapshot->total_tests,
            'verdicts' => array_column($snapshot->test_results, 'verdict'),
            'firstFailure' => $snapshot->first_failure,
            'createdAt' => $snapshot->created_at?->toISOString(),
            ...($withCode ? ['code' => $snapshot->code] : []),
        ];
    }
}
