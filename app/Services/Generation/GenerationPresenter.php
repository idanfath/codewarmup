<?php

namespace App\Services\Generation;

use App\Enums\GenerationStatus;
use App\Models\GenerationJob;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Props of the generation progress page. The page turns these into its
 * steps (Membaca materi, Mengecek soal sebelumnya, ...).
 */
class GenerationPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function show(GenerationJob $generation): array
    {
        $problem = $generation->status === GenerationStatus::Succeeded ? $generation->problem : null;
        $draft = $generation->last_draft;

        return [
            'id' => $generation->id,
            'status' => $generation->status->value,
            'description' => $generation->description,
            'webSearch' => $generation->web_search,
            'materials' => $generation->materials->map(fn (Material $material): array => [
                'name' => $material->pivot->file_name,
                'kind' => $material->isPdf() ? 'pdf' : 'image',
            ])->values(),
            'pageCount' => $generation->materials->sum(fn (Material $material): int => max(1, $material->pageCount())),
            'previousProblemCount' => min(
                (int) config('ai.generation.previous_problems'),
                $generation->user->problems()->where('created_at', '<', $generation->created_at)->count(),
            ),
            'progress' => array_column($generation->progress ?? [], 'step'),
            'activity' => $generation->activity ?? [],
            'questions' => $generation->questions,
            'answers' => $generation->answers,
            'questionRounds' => $generation->question_rounds ?? [],
            'answerDeadline' => $generation->answer_deadline?->toISOString(),
            'submissions' => $generation->submissions,
            'maxSubmissions' => (int) config('ai.generation.max_submissions'),
            // Only the title and level of the latest draft; the rest stays private.
            'draft' => $draft ? ['title' => $draft['title'] ?? '', 'difficulty' => $draft['difficulty'] ?? null] : null,
            'failureReason' => $generation->failure_reason,
            'declineReason' => $generation->decline_reason,
            'failedFiles' => collect($generation->warnings ?? [])->where('type', 'parse_failed')->pluck('file')->values(),
            'problem' => $problem ? [
                'title' => $problem->title,
                'difficulty' => $problem->difficulty->value,
                'topics' => $problem->topics,
                'summary' => $problem->idea_summary,
                'testCount' => $problem->testCases()->count(),
                'timeLimitMs' => $problem->time_limit_ms,
                'editorLanguage' => $problem->editor_language?->value,
                'editorLanguageReason' => $problem->editor_language ? ($draft['editor_language_reason'] ?? '') : '',
                'attemptUrl' => ($attempt = $problem->attempts()->oldest('number')->first())
                    ? route('app.attempts.show', $attempt)
                    : null,
            ] : null,
        ];
    }

    /**
     * The user's generation still in progress, for the generate card (it
     * blocks a new one, F-17) and as a pending row in the problem lists.
     *
     * @return array{url: string, status: string, title: string}|null
     */
    public function active(User $user): ?array
    {
        $generation = $user->generationJobs()->active()->first();
        $generation?->expireIfLate();

        if (! $generation?->status->isActive()) {
            return null;
        }

        $title = $generation->last_draft['title'] ?? null;
        $title = filled($title) ? $title : Str::limit((string) $generation->description, 60);

        if (blank($title)) {
            $title = 'Soal dari '.($generation->materials()->first()?->pivot->file_name ?? 'materimu');
        }

        return [
            'url' => route('app.generations.show', $generation),
            'status' => $generation->status->value,
            'title' => $title,
        ];
    }
}
