<?php

namespace App\Http\Controllers;

use App\Enums\GenerationStatus;
use App\Enums\ProgrammingLanguage;
use App\Http\Requests\AnswerGenerationRequest;
use App\Http\Requests\RetryGenerationRequest;
use App\Http\Requests\StoreGenerationRequest;
use App\Jobs\RunGeneration;
use App\Models\GenerationJob;
use App\Models\Material;
use App\Models\User;
use App\Services\Attempts\AttemptService;
use App\Services\Generation\GenerationPresenter;
use App\Services\Materials\MaterialStore;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Generate a problem (SRS F-01–F-05): start, follow progress, answer the
 * agent's questions, cancel, and try again.
 */
class GenerationController extends Controller
{
    public function __construct(
        private readonly AttemptService $attempts,
        private readonly MaterialStore $materials,
    ) {}

    public function store(StoreGenerationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($blocked = $this->blocked($user)) {
            return $blocked;
        }

        $materials = collect($request->file('materials', []))
            ->map(fn (UploadedFile $file): array => [$this->materials->store($file), $file->getClientOriginalName()]);

        return $this->start($user, (string) $request->input('description', ''), $materials->all(), $request->boolean('web_search', true), $request->language());
    }

    public function show(GenerationJob $generation, GenerationPresenter $presenter): Response
    {
        Gate::authorize('view', $generation);

        $generation->expireIfLate();

        $generation->load('materials');

        return inertia('app/generations/show', ['generation' => $presenter->show($generation)]);
    }

    public function answer(AnswerGenerationRequest $request, GenerationJob $generation): RedirectResponse
    {
        Gate::authorize('update', $generation);

        $generation->expireIfLate();

        if ($generation->status !== GenerationStatus::AwaitingAnswer) {
            return back()->with('error', 'Pertanyaan ini sudah tidak bisa dijawab.');
        }

        $generation->answer(array_values(array_map('trim', $request->validated('answers'))));
        RunGeneration::dispatch($generation);

        return to_route('app.generations.show', $generation);
    }

    public function cancel(GenerationJob $generation): RedirectResponse
    {
        Gate::authorize('update', $generation);

        if ($generation->status->isActive()) {
            $generation->update(['status' => GenerationStatus::Cancelled, 'finished_at' => now()]);
        }

        return to_route('app.dashboard')->with('success', 'Generate soal dibatalkan.');
    }

    /**
     * "Buat ulang": a new job with the same materials and the description,
     * language and web search choice as edited on the ended generation's page.
     */
    public function retry(RetryGenerationRequest $request, GenerationJob $generation): RedirectResponse
    {
        if ($generation->status->isActive() || $generation->status === GenerationStatus::Succeeded) {
            return to_route('app.generations.show', $generation);
        }

        if ($blocked = $this->blocked($request->user())) {
            return $blocked;
        }

        return $this->start(
            $request->user(),
            $request->description(),
            $generation->materials->map(fn (Material $material): array => [$material, $material->pivot->file_name])->all(),
            $request->webSearch(),
            $request->language(),
        );
    }

    /**
     * One thing runs at a time (F-17): an attempt or another generation. And
     * there is a daily quota, since every run is a long AI session.
     */
    private function blocked(User $user): ?RedirectResponse
    {
        if (! $user->canGenerate()) {
            return back()->with('error', 'Akun admin tidak bisa generate soal. Pakai akun user biasa, ya.');
        }

        if ($running = $this->attempts->runningAttempt($user)) {
            return to_route('app.attempts.show', $running)
                ->with('error', 'Selesaikan attempt yang sedang berjalan dulu, atau menyerah.');
        }

        $active = $user->generationJobs()->active()->first();
        $active?->expireIfLate();

        if ($active?->status->isActive()) {
            return to_route('app.generations.show', $active)
                ->with('error', 'Masih ada soal yang sedang dibuat.');
        }

        if (! $user->isTester() && $user->generationsLeftToday() === 0) {
            $limit = config('ai.generation.daily_limit');

            return back()->with('error', "Jatah generate hari ini sudah habis ({$limit} soal). Coba lagi besok, ya.");
        }

        return null;
    }

    /**
     * @param  list<array{0: Material, 1: string}>  $materials  material and the file name it was uploaded as
     * @param  bool  $webSearch  whether the agent may search the web
     * @param  ProgrammingLanguage  $language  the one language the problem is solved in
     */
    private function start(User $user, string $description, array $materials, bool $webSearch, ProgrammingLanguage $language): RedirectResponse
    {
        try {
            $generation = DB::transaction(function () use ($user, $description, $materials, $webSearch, $language): GenerationJob {
                $generation = $user->generationJobs()->create(['description' => trim($description), 'web_search' => $webSearch, 'language' => $language]);
                $position = 0;

                // The same file attached twice is kept once.
                foreach (collect($materials)->unique(fn (array $item): int => $item[0]->id) as [$material, $fileName]) {
                    $generation->materials()->attach($material->id, ['file_name' => mb_substr($fileName, 0, 255), 'position' => ++$position]);
                }

                return $generation;
            });
        } catch (UniqueConstraintViolationException) {
            // Two starts at once: the unique active_user_id index let one in.
            return $this->blocked($user) ?? to_route('app.dashboard');
        }

        RunGeneration::dispatch($generation);

        return to_route('app.generations.show', $generation);
    }
}
