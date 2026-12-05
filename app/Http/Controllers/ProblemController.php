<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Problem;
use App\Services\Attempts\AttemptService;
use App\Services\Generation\GenerationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

class ProblemController extends Controller
{
    public function __construct(
        private readonly AttemptService $attempts,
        private readonly GenerationPresenter $generations,
    ) {}

    /**
     * Soal Saya (F-16): the user's problems, newest first, each with its
     * attempts. Only the columns the list shows are loaded.
     */
    public function index(Request $request): Response
    {
        $problems = $request->user()->problems()
            ->select(['id', 'user_id', 'title', 'difficulty', 'topics', 'created_at'])
            ->with(['attempts' => fn ($query) => $query
                ->select(['id', 'problem_id', 'number', 'status', 'score', 'started_at', 'finished_at'])
                ->orderBy('number'), 'generationJob:id,problem_id'])
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (Problem $problem) => [
                'id' => $problem->id,
                'title' => $problem->title,
                'difficulty' => $problem->difficulty->value,
                'topic' => $problem->topics[0] ?? null,
                // Seeded problems have no generation to show.
                'generationUrl' => $problem->generationJob ? route('app.generations.show', $problem->generationJob) : null,
                'firstAttemptScore' => $problem->attempts->firstWhere('number', 1)?->score,
                'attempts' => $problem->attempts->map(fn (Attempt $attempt) => [
                    'number' => $attempt->number,
                    'status' => $attempt->status->value,
                    'score' => $attempt->score,
                    'at' => ($attempt->finished_at ?? $attempt->started_at)->toISOString(),
                    'url' => route('app.attempts.show', $attempt),
                ])->values(),
            ]);

        $running = $this->attempts->runningAttempt($request->user());

        return inertia('app/problems/index', [
            'problems' => $problems,
            // Attempt baru is disabled while any attempt runs (F-17).
            'runningAttemptUrl' => $running ? route('app.attempts.show', $running) : null,
            // Shown above the list until it turns into a problem.
            'activeGeneration' => $this->generations->active($request->user()),
        ]);
    }

    /**
     * Deletes the problem with its tests, attempts, snapshots and hint events
     * (foreign keys cascade). A running attempt counts as Menyerah first, so
     * the day still counts for the streak (F-17).
     */
    public function destroy(Problem $problem): RedirectResponse
    {
        Gate::authorize('delete', $problem);

        $problem->attempts()->running()->get()
            ->each(fn (Attempt $attempt) => $this->attempts->giveUp($attempt));

        $problem->delete();

        return to_route('app.problems.index')->with('success', 'Soal dihapus.');
    }
}
