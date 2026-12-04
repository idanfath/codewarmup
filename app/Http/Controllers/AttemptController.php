<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttemptCodeRequest;
use App\Models\Attempt;
use App\Models\Problem;
use App\Services\Attempts\AttemptAlreadyRunning;
use App\Services\Attempts\AttemptFinished;
use App\Services\Attempts\AttemptPresenter;
use App\Services\Attempts\AttemptService;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\Generation\GenerationInProgress;
use App\Services\Judging\Judge;
use App\Services\Judging\TestOutcome;
use App\Services\Review\ReviewChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * The problem page and everything done on it (SRS F-07–F-11, F-15, F-17).
 * One URL per attempt: the problem page while it runs, the review after.
 */
class AttemptController extends Controller
{
    private const RUNNER_DOWN = 'Runner sedang tidak bisa dihubungi. Coba lagi sebentar lagi.';

    public function __construct(
        private readonly AttemptService $attempts,
        private readonly AttemptPresenter $presenter,
        private readonly ReviewChatService $reviews,
    ) {}

    /** Attempt baru / Ulangi soal (F-15). Refused while another attempt runs (F-17). */
    public function store(Request $request, Problem $problem): RedirectResponse
    {
        Gate::authorize('view', $problem);

        try {
            $attempt = $this->attempts->start($request->user(), $problem);
        } catch (AttemptAlreadyRunning $e) {
            return to_route('app.attempts.show', $e->running)
                ->with('error', 'Selesaikan attempt yang sedang berjalan dulu, atau menyerah.');
        } catch (GenerationInProgress $e) {
            return to_route('app.generations.show', $e->generation)
                ->with('error', 'Tunggu generate soal ini selesai dulu.');
        }

        return to_route('app.attempts.show', $attempt);
    }

    public function show(Request $request, Attempt $attempt): Response
    {
        Gate::authorize('view', $attempt);

        $attempt->load(['problem', 'hintEvents']);

        if ($attempt->status->isFinished()) {
            $attempt->load('snapshots');
            $this->reviews->ensureOpening($attempt);

            return inertia('app/attempts/review', $this->presenter->review(
                $attempt,
                $this->attempts->runningAttempt($request->user()),
            ));
        }

        return inertia('app/attempts/work', $this->presenter->work($attempt));
    }

    /** Autosave of the code being typed. */
    public function draft(AttemptCodeRequest $request, Attempt $attempt): HttpResponse|JsonResponse
    {
        try {
            $this->attempts->saveDraft($attempt, $request->language(), $request->code());
        } catch (AttemptFinished) {
            return response()->json(['message' => 'Attempt ini sudah selesai.'], 409);
        }

        return response()->noContent();
    }

    /**
     * Jalankan on the samples (F-07): a verdict per sample, nothing stored,
     * no effect on the score. Samples are public, so full texts are returned.
     */
    public function run(AttemptCodeRequest $request, Attempt $attempt, Judge $judge): JsonResponse
    {
        if ($attempt->status->isFinished()) {
            return response()->json(['message' => 'Attempt ini sudah selesai.'], 409);
        }

        $problem = $attempt->problem;

        try {
            $judgement = $judge->judge(
                $request->language(),
                $request->code(),
                $problem->testCases()->where('is_sample', true)->get(),
                $problem->time_limit_ms,
            );
        } catch (RunnerUnavailable $e) {
            report($e);

            return response()->json(['message' => self::RUNNER_DOWN], 503);
        }

        return response()->json([
            'results' => array_map(fn (TestOutcome $outcome): array => [
                ...$outcome->detail(),
                'time_ms' => $outcome->timeMs,
            ], $judgement->outcomes),
        ]);
    }

    /** Submit (F-07, F-10): judge every test; a full pass ends the attempt (F-11). */
    public function submit(AttemptCodeRequest $request, Attempt $attempt): RedirectResponse
    {
        try {
            $outcome = $this->attempts->submit($attempt, $request->language(), $request->code());
        } catch (AttemptFinished) {
            return to_route('app.attempts.show', $attempt);
        } catch (RunnerUnavailable $e) {
            report($e);

            return back()->with('error', self::RUNNER_DOWN);
        }

        if ($outcome->finished) {
            return to_route('app.attempts.show', $attempt)->with('success', 'Semua test lolos!');
        }

        return $outcome->unchanged
            ? back()->with('error', 'Kode sama dengan submit terakhir, jadi tidak dinilai ulang.')
            : back();
    }

    /** Opens the next hint (F-08). */
    public function openHint(Attempt $attempt): RedirectResponse
    {
        Gate::authorize('update', $attempt);

        try {
            $this->attempts->openHint($attempt);
        } catch (AttemptFinished) {
            return to_route('app.attempts.show', $attempt);
        }

        return back();
    }

    /** Menyerah (F-09): ends the attempt and opens the review. */
    public function giveUp(Attempt $attempt): RedirectResponse
    {
        Gate::authorize('update', $attempt);

        try {
            $this->attempts->giveUp($attempt);
        } catch (AttemptFinished) {
            // Already over: just show the review.
        }

        return to_route('app.attempts.show', $attempt);
    }
}
