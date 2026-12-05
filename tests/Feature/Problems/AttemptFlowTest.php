<?php

use App\Enums\AttemptStatus;
use App\Enums\GenerationStatus;
use App\Enums\ProgrammingLanguage;
use App\Models\Attempt;
use App\Models\GenerationJob;
use App\Models\Problem;
use App\Models\User;
use App\Services\CodeRunner\CodeRunner;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\FakeCodeRunner;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->runner = new FakeCodeRunner;
    $this->app->instance(CodeRunner::class, $this->runner);

    $this->user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->problem = Problem::factory()->withTests(4)->for($this->user)->create();
});

function startAttempt(): Attempt
{
    test()->actingAs(test()->user)->post(route('app.attempts.store', test()->problem));

    return test()->user->attempts()->latest('id')->firstOrFail();
}

function submitCode(Attempt $attempt, string $code, string $language = 'python')
{
    return test()->actingAs(test()->user)
        ->from(route('app.attempts.show', $attempt))
        ->post(route('app.attempts.submit', $attempt), ['language' => $language, 'code' => $code]);
}

test('starting an attempt opens the problem page without solutions or hidden tests', function () {
    $this->actingAs($this->user)
        ->post(route('app.attempts.store', $this->problem))
        ->assertRedirect(route('app.attempts.show', $attempt = Attempt::firstOrFail()));

    expect($attempt->number)->toBe(1)->and($attempt->status)->toBe(AttemptStatus::Running);

    $response = $this->get(route('app.attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/attempts/work')
            ->where('problem.title', 'Jumlah Dua Bilangan')
            ->has('problem.samples', 2)
            ->where('problem.samples.0.input', "1 10\n")
            ->where('lastSubmit', null));

    $props = json_encode($response->viewData('page')['props']);
    expect($props)
        ->not->toContain('reference_solution')
        ->not->toContain('print(a + b)')
        ->not->toContain('4 40'); // a hidden test input
});

test('a second attempt cannot start while one is running, on any problem', function () {
    $running = startAttempt();
    $other = Problem::factory()->withTests()->for($this->user)->create();

    $this->post(route('app.attempts.store', $other))
        ->assertRedirect(route('app.attempts.show', $running))
        ->assertSessionHas('error');

    expect($this->user->attempts()->count())->toBe(1);
});

test('a finished attempt allows a new one, numbered after it', function () {
    $first = startAttempt();
    $this->post(route('app.attempts.give-up', $first));

    $second = startAttempt();

    expect($second->number)->toBe(2)->and($second->id)->not->toBe($first->id);
});

test('a failing submit stores a snapshot with verdicts and the first failed test', function () {
    $attempt = startAttempt();

    submitCode($attempt, 'FIRST_ONLY')->assertRedirect(route('app.attempts.show', $attempt));

    $snapshot = $attempt->snapshots()->sole();
    expect($snapshot->passed_tests)->toBe(1)
        ->and($snapshot->total_tests)->toBe(4)
        ->and(array_column($snapshot->test_results, 'verdict'))->toBe(['passed', 'wrong', 'wrong', 'wrong'])
        ->and($snapshot->first_failure)->toMatchArray([
            'position' => 2, 'verdict' => 'wrong', 'input' => "2 20\n", 'expected' => "22\n", 'actual' => "-1\n",
        ])
        ->and($attempt->fresh()->status)->toBe(AttemptStatus::Running);

    $this->get(route('app.attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page
            ->where('lastSubmit.passed', 1)
            ->where('lastSubmit.verdicts', ['passed', 'wrong', 'wrong', 'wrong'])
            ->where('attempt.submitCount', 1));
});

test('runner verdicts map to test verdicts', function (string $code, string $verdict) {
    $attempt = startAttempt();

    submitCode($attempt, $code);

    expect($attempt->snapshots()->sole()->test_results[0]['verdict'])->toBe($verdict);
})->with([
    'crash' => ['CRASH', 'runtime_error'],
    'too slow' => ['SLOW', 'timeout'],
    'does not compile' => ['BROKEN', 'compile_error'],
]);

test('passing every test finishes the attempt with a score and opens the review', function () {
    $attempt = startAttempt();
    submitCode($attempt, 'ZERO');
    $this->post(route('app.attempts.hints.store', $attempt));

    submitCode($attempt, 'SUM')
        ->assertRedirect(route('app.attempts.show', $attempt))
        ->assertSessionHas('success');

    $attempt->refresh();
    expect($attempt->status)->toBe(AttemptStatus::Passed)
        ->and($attempt->finished_at)->not->toBeNull()
        // 100 - hint 1 (5) - one failed submit (3)
        ->and($attempt->score)->toBe(92)
        ->and($attempt->score_breakdown)->toMatchArray(['passed' => true, 'hint_penalty' => 5, 'submit_penalty' => 3]);

    $this->get(route('app.attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/attempts/review')
            ->where('attempt.score', 92)
            ->has('submits', 2)
            ->where('submits.1.code', 'SUM')
            ->where('hints.0.afterSubmits', 1)
            ->where('problem.hintCount', 3)
            ->where('problem.testCount', 4)
            ->where('problem.referenceSolution.code', "a, b = map(int, input().split())\nprint(a + b)\n")
            ->where('problem.bruteForceSolution', null)
            ->where('problem.generationUrl', null)
            ->where('runningAttemptUrl', null));
});

test('the review shows the brute force, and both pages link back to the generation', function () {
    $attempt = startAttempt();
    $attempt->problem->update(['brute_force_solution' => "print(sum(map(int, input().split())))\n"]);
    $generation = GenerationJob::factory()->for($attempt->user)->create([
        'problem_id' => $attempt->problem_id, 'status' => GenerationStatus::Succeeded,
    ]);

    $this->get(route('app.attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/attempts/work')
            ->where('problem.generationUrl', route('app.generations.show', $generation))
            ->missing('problem.bruteForceSolution'));

    $attempt->update(['status' => AttemptStatus::GaveUp, 'finished_at' => now(), 'score' => 0, 'score_breakdown' => ['passed' => false]]);

    $this->get(route('app.attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/attempts/review')
            ->where('problem.bruteForceSolution', ['language' => 'python', 'code' => "print(sum(map(int, input().split())))\n"])
            ->where('problem.generationUrl', route('app.generations.show', $generation)));
});

test('the same code twice is neither judged nor stored again', function () {
    $attempt = startAttempt();
    submitCode($attempt, "ZERO\n");

    submitCode($attempt, "ZERO  \n\n")->assertSessionHas('error');

    expect($attempt->snapshots()->count())->toBe(1)
        ->and($this->runner->calls)->toHaveCount(1);
});

test('a problem is solved in its own language only, under its own time limit', function () {
    $this->problem->update(['language' => ProgrammingLanguage::Java, 'time_limit_ms' => 1500]);
    $attempt = startAttempt();

    submitCode($attempt, 'ZERO')->assertSessionHasErrors(['language' => 'Soal ini dikerjakan dalam Java.']);
    $this->postJson(route('app.attempts.run', $attempt), ['language' => 'cpp', 'code' => 'ZERO'])->assertUnprocessable();
    submitCode($attempt, 'ZERO', 'java')->assertSessionHasNoErrors();

    expect($attempt->language)->toBe(ProgrammingLanguage::Java)
        ->and($this->runner->calls)->toHaveCount(1)
        ->and($this->runner->calls[0]['time_limit_ms'])->toBe(1500);
});

test('the editor opens with the problem\'s language and its own starter', function () {
    $this->problem->update(['language' => ProgrammingLanguage::Cpp, 'starter_code' => "int n; std::cin >> n;\n"]);

    $this->get(route('app.attempts.show', startAttempt()))
        ->assertInertia(fn (Assert $page) => $page
            ->where('problem.language', 'cpp')
            ->where('problem.starterCode', "int n; std::cin >> n;\n")
            ->where('attempt.language', 'cpp'));
});

test('a runner outage stores nothing and leaves the attempt running', function () {
    $attempt = startAttempt();

    submitCode($attempt, 'DOWN')->assertSessionHas('error');

    expect($attempt->snapshots()->count())->toBe(0)
        ->and($attempt->fresh()->status)->toBe(AttemptStatus::Running);
});

test('giving up scores from the best submit and locks the attempt', function () {
    $attempt = startAttempt();
    submitCode($attempt, 'FIRST_ONLY');

    $this->post(route('app.attempts.give-up', $attempt))
        ->assertRedirect(route('app.attempts.show', $attempt));

    $attempt->refresh();
    // round(50 * 1/4) = 13, minus one failed submit (3)
    expect($attempt->status)->toBe(AttemptStatus::GaveUp)->and($attempt->score)->toBe(10);

    submitCode($attempt, 'SUM');
    $this->post(route('app.attempts.hints.store', $attempt));
    $this->putJson(route('app.attempts.draft', $attempt), ['language' => 'python', 'code' => 'x'])->assertStatus(409);

    expect($attempt->snapshots()->count())->toBe(1)
        ->and($attempt->hintEvents()->count())->toBe(0)
        ->and($attempt->fresh()->score)->toBe(10);
});

test('hints open in order and stop after the last one', function () {
    $attempt = startAttempt();

    foreach (range(1, 4) as $_) {
        $this->post(route('app.attempts.hints.store', $attempt));
    }

    expect($attempt->hintEvents()->pluck('level')->all())->toBe([1, 2, 3]);

    $this->get(route('app.attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page->where('attempt.hints.1', ['level' => 2, 'text' => 'Jumlahkan.']));
});

test('autosave keeps the draft in the problem\'s language', function () {
    $attempt = startAttempt();

    $this->putJson(route('app.attempts.draft', $attempt), ['language' => 'python', 'code' => 'print(1)'])->assertNoContent();
    $this->putJson(route('app.attempts.draft', $attempt), ['language' => 'go', 'code' => ''])->assertUnprocessable();

    expect($attempt->refresh()->drafts)->toBe(['python' => 'print(1)']);
});

test('autosaves do not use up the submit rate limit', function () {
    $attempt = startAttempt();

    foreach (range(1, 25) as $i) {
        $this->putJson(route('app.attempts.draft', $attempt), ['language' => 'python', 'code' => "print({$i})"])->assertNoContent();
    }

    submitCode($attempt, 'ZERO')->assertSessionHasNoErrors()->assertSessionMissing('error');

    expect($attempt->snapshots()->count())->toBe(1);
});

test('Jalankan judges only the samples and stores nothing', function () {
    $attempt = startAttempt();

    $this->postJson(route('app.attempts.run', $attempt), ['language' => 'python', 'code' => 'FIRST_ONLY'])
        ->assertOk()
        ->assertJsonCount(2, 'results')
        ->assertJsonPath('results.0.verdict', 'passed')
        ->assertJsonPath('results.1.verdict', 'wrong')
        ->assertJsonPath('results.1.expected', "22\n");

    expect($attempt->snapshots()->count())->toBe(0);
});

test('finishing counts the day for the streak once, in the user time zone', function (?string $lastDate, int $streak, int $expected) {
    $this->travelTo('2026-12-04 20:00:00 UTC'); // already 5 December in Jakarta
    $this->user->forceFill(['current_streak' => $streak, 'last_streak_date' => $lastDate])->save();

    $this->post(route('app.attempts.give-up', startAttempt()));

    expect($this->user->fresh())
        ->current_streak->toBe($expected)
        ->last_streak_date->toDateString()->toBe('2026-12-05');
})->with([
    'first ever' => [null, 0, 1],
    'yesterday' => ['2026-12-04', 4, 5],
    'missed a day' => ['2026-12-03', 4, 1],
    'already today' => ['2026-12-05', 4, 4],
]);

test('deleting a problem with a running attempt counts as giving up first', function () {
    startAttempt();

    $this->delete(route('app.problems.destroy', $this->problem))->assertRedirect(route('app.problems.index'));

    expect($this->user->fresh()->current_streak)->toBe(1)
        ->and(Problem::count())->toBe(0);
});

test('other users get a 404 for every attempt route', function () {
    $attempt = startAttempt();
    $this->actingAs(User::factory()->create());

    $this->get(route('app.attempts.show', $attempt))->assertNotFound();
    $this->post(route('app.attempts.store', $this->problem))->assertNotFound();
    $this->post(route('app.attempts.submit', $attempt), ['language' => 'python', 'code' => 'SUM'])->assertNotFound();
    $this->putJson(route('app.attempts.draft', $attempt), ['language' => 'python', 'code' => 'x'])->assertNotFound();
    $this->postJson(route('app.attempts.run', $attempt), ['language' => 'python', 'code' => 'x'])->assertNotFound();
    $this->post(route('app.attempts.hints.store', $attempt))->assertNotFound();
    $this->post(route('app.attempts.give-up', $attempt))->assertNotFound();

    expect($attempt->fresh()->status)->toBe(AttemptStatus::Running);
});

test('submit validates language and code', function (array $payload, string $field) {
    $attempt = startAttempt();

    submitCode($attempt, ...$payload)->assertSessionHasErrors($field);
})->with([
    'empty code' => [['', 'python'], 'code'],
    'unknown language' => [['SUM', 'rust'], 'language'],
]);
