<?php

use App\Enums\ProgrammingLanguage;
use App\Models\User;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;
use GuzzleHttp\Promise\Promise;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.piston.url' => 'http://piston.test',
        'services.piston.run_timeout_ms' => 3000,
        'services.piston.compile_timeout_ms' => 10000,
        'services.piston.memory_limit_mb' => 256,
    ]);
});

/** @param  array<string, mixed>  $run */
function pistonReplies(array $run, ?array $compile = null): void
{
    Http::fake(['piston.test/*' => Http::response(array_filter([
        'language' => 'python',
        'version' => '3.12.0',
        'compile' => $compile,
        'run' => $run + ['signal' => null, 'stdout' => '', 'stderr' => '', 'code' => 0, 'status' => null, 'memory' => 4_000_000, 'wall_time' => 20],
    ]))]);
}

function runCode(array $payload = [])
{
    return test()->actingAs(User::factory()->create())->postJson(route('app.run'), $payload + [
        'language' => 'python',
        'code' => 'print(input())',
        'stdin' => "hai\n",
    ]);
}

test('the editor page renders for a signed-in user', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.editor'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/editor'));
});

test('a run returns raw output and sends the code to piston', function () {
    pistonReplies(['stdout' => "hai\n", 'stderr' => "warn\n", 'wall_time' => 28, 'memory' => 3_752_000]);

    runCode()->assertOk()->assertExactJson([
        'status' => 'ok',
        'stdout' => "hai\n",
        'stderr' => "warn\n",
        'exit_code' => 0,
        'time_ms' => 28,
        'memory_kb' => 3752,
    ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'http://piston.test/api/v2/execute'
        && $request['language'] === 'python'
        && $request['files'] === [['name' => 'main.py', 'content' => 'print(input())']]
        && $request['stdin'] === "hai\n"
        && $request['run_timeout'] === 3000
        && $request['run_memory_limit'] === 256 * 1024 * 1024);
});

test('each language maps to its piston runtime and file name', function (string $language, string $runtime, string $file) {
    pistonReplies([]);

    runCode(['language' => $language])->assertOk();

    Http::assertSent(fn (Request $request) => $request['language'] === $runtime
        && $request['files'][0]['name'] === $file);
})->with([
    ['python', 'python', 'main.py'],
    ['cpp', 'c++', 'main'],
    ['c', 'c', 'main'],
    ['java', 'java', 'Main.java'],
    ['javascript', 'javascript', 'main.js'],
    ['go', 'go', 'main.go'],
]);

test('a compile error returns the cleaned compiler output', function () {
    pistonReplies(['code' => 1, 'status' => 'RE'], [
        'code' => 1,
        'stderr' => "main.cpp.cpp:1:19: error: 'x' was not declared\nchmod: cannot access 'a.out': No such file or directory\n",
    ]);

    runCode(['language' => 'cpp', 'code' => 'int main(){return x;}'])
        ->assertOk()
        ->assertJsonPath('status', 'compile_error')
        ->assertJsonPath('stderr', "main.cpp:1:19: error: 'x' was not declared\n")
        ->assertJsonPath('time_ms', null);
});

test('piston outcomes map to run statuses', function (array $run, string $status) {
    pistonReplies($run);

    runCode()->assertOk()->assertJsonPath('status', $status);
})->with([
    'timeout' => [['status' => 'TO', 'signal' => 'SIGKILL', 'code' => null], 'timeout'],
    'too much output' => [['status' => 'OL', 'signal' => 'SIGKILL', 'code' => null], 'output_limit'],
    'memory cap' => [['status' => 'RE', 'code' => 137, 'memory' => 268_432_000], 'memory_limit'],
    'crash' => [['status' => 'RE', 'code' => 1, 'stderr' => 'ZeroDivisionError'], 'runtime_error'],
    'killed, not memory' => [['status' => 'SG', 'code' => 137, 'memory' => 10_000_000], 'runtime_error'],
]);

test('output over the judge cap is an output limit, unless the cap was raised', function () {
    config(['services.piston.output_limit_bytes' => 10]);
    pistonReplies(['stdout' => str_repeat('x', 11)]);

    $runner = app(CodeRunner::class);
    $capped = $runner->run(ProgrammingLanguage::Python, 'print()');
    $raised = $runner->withOutputLimit(100)->run(ProgrammingLanguage::Python, 'print()');

    expect($capped->status)->toBe(RunStatus::OutputLimit)
        ->and($capped->stdout)->toBe(str_repeat('x', 10))
        ->and($raised->status)->toBe(RunStatus::Ok)
        ->and($raised->stdout)->toBe(str_repeat('x', 11));
});

test('an unreachable runner gives a friendly 503', function () {
    Http::fake(['piston.test/*' => fn () => throw new ConnectionException('refused')]);

    runCode()->assertStatus(503)->assertJsonPath('message', 'Runner sedang tidak bisa dihubungi. Coba lagi sebentar lagi.');
});

test('a piston error response gives a friendly 503', function () {
    Http::fake(['piston.test/*' => Http::response(['message' => 'runtime is unknown'], 400)]);

    runCode()->assertStatus(503);
});

test('bad input is rejected before reaching piston', function (array $payload, string $field) {
    Http::fake();

    runCode($payload)->assertUnprocessable()->assertJsonValidationErrors($field);

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'piston.test'));
})->with([
    'unknown language' => [['language' => 'rust'], 'language'],
    'empty code' => [['code' => ''], 'code'],
    'code over 64 KB' => [['code' => str_repeat('x', 65537)], 'code'],
    'stdin over 64 KB' => [['stdin' => str_repeat('x', 65537)], 'stdin'],
]);

test('guests cannot run code or open the editor', function () {
    Http::fake();

    $this->postJson(route('app.run'), ['language' => 'python', 'code' => 'print(1)'])->assertUnauthorized();
    $this->get(route('app.editor'))->assertRedirect(route('login'));
});

test('code and stdin keep their whitespace', function () {
    pistonReplies([]);

    runCode(['code' => "\n    print(1)  \n", 'stdin' => "  3 4  \n\n"])->assertOk();

    Http::assertSent(fn (Request $request) => $request['stdin'] === "  3 4  \n\n"
        && $request['files'][0]['content'] === "\n    print(1)  \n");
});

test('judging sends every input to piston with the time limit, clamped to the server cap', function () {
    config(['services.piston.max_run_timeout_ms' => 5000]);
    Http::fake(['piston.test/*' => fn (Request $request) => Http::response([
        'run' => ['stdout' => $request['stdin'], 'stderr' => '', 'code' => 0, 'status' => null, 'memory' => 1_000_000, 'wall_time' => 10],
    ])]);

    $results = app(CodeRunner::class)->runMany(ProgrammingLanguage::Java, 'class Main {}', ["1\n", "2\n", "3\n"], 9000);

    expect(array_map(fn (RunResult $result) => $result->stdout, $results))->toBe(["1\n", "2\n", "3\n"]);
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request) => $request['run_timeout'] === 5000 && $request['run_cpu_time'] === 5000);
});

test('results keep the test order when piston answers out of order', function () {
    Http::fake(['piston.test/*' => fn (Request $request) => Http::response([
        'run' => ['stdout' => $request['stdin'], 'stderr' => '', 'code' => 0, 'status' => null],
    ])]);

    // Hold back the first test's reply until it is waited on, so it finishes last.
    Http::globalMiddleware(fn (callable $handler) => function ($request, array $options) use ($handler) {
        if (! str_contains((string) $request->getBody(), '"stdin":"1\\n"')) {
            return $handler($request, $options);
        }

        $late = new Promise(function () use (&$late, $handler, $request, $options) {
            $late->resolve($handler($request, $options)->wait());
        });

        return $late;
    });

    $results = app(CodeRunner::class)->runMany(ProgrammingLanguage::Python, 'x', ["1\n", "2\n", "3\n"], 1000);

    expect(array_map(fn (RunResult $result) => $result->stdout, $results))->toBe(["1\n", "2\n", "3\n"]);
});

test('judging fails as a whole when any run cannot reach piston', function () {
    Http::fake(['piston.test/*' => Http::sequence()
        ->push(['run' => ['stdout' => '', 'code' => 0]])
        ->push(['message' => 'busy'], 500)]);

    app(CodeRunner::class)->runMany(ProgrammingLanguage::Python, 'x', ['a', 'b'], 1000);
})->throws(RunnerUnavailable::class);
