<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Problem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

class ProblemController extends Controller
{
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
                ->orderBy('number')])
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (Problem $problem) => [
                'id' => $problem->id,
                'title' => $problem->title,
                'difficulty' => $problem->difficulty->value,
                'topic' => $problem->topics[0] ?? null,
                'firstAttemptScore' => $problem->attempts->firstWhere('number', 1)?->score,
                'attempts' => $problem->attempts->map(fn (Attempt $attempt) => [
                    'number' => $attempt->number,
                    'status' => $attempt->status->value,
                    'score' => $attempt->score,
                    'at' => ($attempt->finished_at ?? $attempt->started_at)->toISOString(),
                    // Filled in once the problem and review pages exist.
                    'url' => null,
                ])->values(),
            ]);

        return inertia('app/problems/index', [
            'problems' => $problems,
        ]);
    }

    /**
     * Deletes the problem with its tests, attempts, snapshots and hint events
     * (foreign keys cascade).
     */
    public function destroy(Problem $problem): RedirectResponse
    {
        Gate::authorize('delete', $problem);

        $problem->delete();

        return to_route('app.problems.index')->with('success', 'Soal dihapus.');
    }
}
