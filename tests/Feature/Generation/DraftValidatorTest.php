<?php

use App\Models\Problem;
use App\Models\User;
use App\Services\Ai\Embedder;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;
use App\Services\Generation\DraftValidator;
use App\Services\Generation\ProblemDraft;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Tests\Fakes\ScriptedCodeRunner;

uses(LazilyRefreshDatabase::class);

/**
 * A valid draft: tests are lists of numbers, the answer is their sum.
 * Test 9 comes from a generator script.
 *
 * @param  array<string, mixed>  $overrides
 */
function draft(array $overrides = []): ProblemDraft
{
    $tests = array_map(fn (int $i): array => ['input' => "{$i} {$i}", 'small' => $i <= 6], range(1, 8));
    $tests[] = ['generator' => 'GEN', 'small' => false];

    return ProblemDraft::fromArray($overrides + [
        'title' => 'Jumlah Semua',
        'difficulty' => 'easy',
        'topics' => ['Array'],
        'idea_summary' => 'Jumlahkan semua bilangan.',
        'statement_md' => 'Hitung jumlah semua bilangan.',
        'hints' => ['Satu', 'Dua', 'Tiga'],
        'editorial_md' => 'Jumlahkan.',
        'reference_solution' => "REF\nprint(sum(map(int, open(0).read().split())))",
        'brute_force_solution' => 'BRUTE',
        'tests' => $tests,
    ]);
}

/** Sums the numbers in stdin, as both solutions should. */
function sumOf(string $stdin): string
{
    return array_sum(array_map('intval', preg_split('/\s+/', trim($stdin)))).PHP_EOL;
}

/**
 * @param  (Closure(string, string, int): (RunResult|string|null))|null  $override  null falls through to the correct behaviour
 */
function scriptRunner(?Closure $override = null): ScriptedCodeRunner
{
    $runner = new ScriptedCodeRunner(function (string $code, string $stdin, int $outputLimit) use ($override): RunResult|string {
        if ($override && ($result = $override($code, $stdin, $outputLimit)) !== null) {
            return $result;
        }

        return $code === 'GEN' ? "1000 2000 3000\n" : sumOf($stdin);
    });

    app()->instance(CodeRunner::class, $runner);

    return $runner;
}

/**
 * @param  list<float>|Throwable  $vector
 */
function embedderReturns(array|Throwable $vector): void
{
    app()->instance(Embedder::class, new class($vector) extends Embedder
    {
        public function __construct(private array|Throwable $vector) {}

        public function embed(array $texts, ?User $user = null): array
        {
            if ($this->vector instanceof Throwable) {
                throw $this->vector;
            }

            return [$this->vector];
        }
    });
}

beforeEach(fn () => embedderReturns([1.0, 0.0]));

function validateDraft(ProblemDraft $draft, ?User $user = null)
{
    return app(DraftValidator::class)->validate($draft, $user ?? User::factory()->create());
}

test('a valid draft passes with expected outputs, samples, time limit and embedding', function () {
    $runner = scriptRunner(fn (string $code, string $stdin) => $stdin === "5 5\n" && str_starts_with($code, 'REF')
        ? new RunResult(RunStatus::Ok, "10\n", '', 0, 600, 3000)
        : null);

    $result = validateDraft(draft());

    expect($result->passed())->toBeTrue()
        ->and($result->tests)->toHaveCount(9)
        ->and($result->tests[0])->toBe(['input' => "1 1\n", 'expected_output' => "2\n", 'is_sample' => true, 'is_small' => true])
        ->and($result->tests[2]['is_sample'])->toBeFalse()
        ->and($result->tests[8])->toMatchArray(['input' => "1000 2000 3000\n", 'expected_output' => "6000\n", 'is_small' => false])
        ->and($result->timeLimitMs)->toBe(1800)
        ->and($result->embedding)->toBe([1.0, 0.0]);

    $generatorRun = collect($runner->calls)->firstWhere('code', 'GEN');
    expect($generatorRun['output_limit'])->toBe(config('ai.generation.max_input_bytes'))
        // Reference twice on all 9 tests, brute force on the 6 small ones, then on the 3 large ones under the time limit.
        ->and(collect($runner->calls)->filter(fn ($call) => str_starts_with($call['code'], 'REF')))->toHaveCount(18)
        ->and(collect($runner->calls)->where('code', 'BRUTE'))->toHaveCount(9)
        ->and(collect($runner->calls)->where('code', 'BRUTE')->last()['time_limit_ms'])->toBe(1800);
});

test('the time limit is at least one second', function () {
    scriptRunner();

    expect(validateDraft(draft())->timeLimitMs)->toBe(1000);
});

test('structure problems are reported without running any code', function () {
    $runner = scriptRunner();
    $tests = array_map(fn (int $i): array => ['input' => '1', 'small' => $i > 1], range(1, 7));
    $tests[] = ['input' => '1', 'generator' => 'GEN', 'small' => true];

    $result = validateDraft(draft([
        'title' => '',
        'difficulty' => 'brutal',
        'hints' => ['Satu', 'Dua'],
        'brute_force_solution' => ' ',
        'tests' => $tests,
    ]));

    expect($result->passed())->toBeFalse()
        ->and($runner->calls)->toBe([])
        ->and($result->feedback())
        ->toContain('title is empty')
        ->toContain('difficulty must be one of')
        ->toContain('exactly 3 non-empty hints')
        ->toContain('brute_force_solution is empty')
        ->toContain('test 1 is shown as an example, so it must be small')
        ->toContain('test 8 needs exactly one of input or generator');
});

test('too few tests or too few small tests fail', function (array $tests, string $message) {
    scriptRunner();

    expect(validateDraft(draft(['tests' => $tests]))->feedback())->toContain($message);
})->with([
    'seven tests' => [array_fill(0, 7, ['input' => '1', 'small' => true]), 'needs 8 to 15 tests (got 7)'],
    'sixteen tests' => [array_fill(0, 16, ['input' => '1', 'small' => true]), 'needs 8 to 15 tests (got 16)'],
    'four small' => [[...array_fill(0, 4, ['input' => '1', 'small' => true]), ...array_fill(0, 5, ['input' => '1', 'small' => false])], 'at least 5 tests must be marked small (got 4)'],
]);

test('hints may not hold a code block or reference code', function () {
    scriptRunner();

    $result = validateDraft(draft(['hints' => [
        "Coba ini:\n```python\nprint(1)\n```",
        'Pakai print(sum(map(int, open(0).read().split()))) saja.',
        'Tiga',
    ]]));

    expect($result->passed())->toBeFalse()
        ->and($result->feedback())
        ->toContain('hint 1 contains a code block')
        ->toContain('hint 2 copies reference code');
});

test('a failing reference is reported per test with its error', function (RunResult $run, string $message) {
    scriptRunner(fn (string $code, string $stdin) => str_starts_with($code, 'REF') && $stdin === "3 3\n" ? $run : null);

    $result = validateDraft(draft());

    expect($result->passed())->toBeFalse()
        ->and($result->tests)->toBe([])
        ->and($result->feedback())->toContain('test 3 (input: 3 3)')->toContain($message);
})->with([
    'crash' => [new RunResult(RunStatus::RuntimeError, '', 'ZeroDivisionError: division by zero', 1, 20, 3000), 'runtime_error. ZeroDivisionError'],
    'too slow' => [new RunResult(RunStatus::Timeout, '', '', null, 3000, 3000), 'took over 3000 ms'],
    'too much output' => [new RunResult(RunStatus::OutputLimit, str_repeat('1', 100), '', null, 20, 3000), 'over the output cap'],
    'silent' => [new RunResult(RunStatus::Ok, "\n", '', 0, 20, 3000), 'printed nothing'],
]);

test('a reference that prints something else the second time is not deterministic', function () {
    $runs = 0;
    scriptRunner(function (string $code, string $stdin) use (&$runs) {
        if (str_starts_with($code, 'REF') && $stdin === "2 2\n") {
            return ++$runs === 1 ? "4\n" : "5\n";
        }

        return null;
    });

    expect(validateDraft(draft())->feedback())
        ->toContain('[determinism] test 2: the reference gave a different output on a second run');
});

test('the brute force must agree with the reference on small tests', function () {
    scriptRunner(fn (string $code, string $stdin) => $code === 'BRUTE' && $stdin === "4 4\n" ? "9\n" : null);

    $feedback = validateDraft(draft())->feedback();

    expect($feedback)->toContain('[brute_force] test 4 (input: 4 4): reference printed 8 but brute force printed 9');
});

test('a brute force too slow for a small test says the test is too big', function () {
    scriptRunner(fn (string $code, string $stdin) => $code === 'BRUTE' && $stdin === "6 6\n"
        ? new RunResult(RunStatus::Timeout, '', '', null, 10000, 3000)
        : null);

    expect(validateDraft(draft())->feedback())->toContain('Small tests must be small enough for the brute force');
});

test('a generator script that crashes fails before the reference runs', function () {
    $runner = scriptRunner(fn (string $code) => $code === 'GEN'
        ? new RunResult(RunStatus::RuntimeError, '', 'NameError: x', 1, 20, 3000)
        : null);

    $result = validateDraft(draft());

    expect($result->feedback())->toContain('[generator] test 9: the generator script ended with runtime_error. NameError: x')
        ->and(collect($runner->calls)->filter(fn ($call) => str_starts_with($call['code'], 'REF')))->toBeEmpty();
});

test('a draft too close to one of the user\'s problems is a duplicate', function () {
    scriptRunner();
    $user = User::factory()->create();
    Problem::factory()->for($user)->create(['title' => 'Jumlah Lama', 'embedding' => [0.99, 0.1]]);
    Problem::factory()->for($user)->create(['title' => 'Beda', 'embedding' => [0.0, 1.0]]);
    Problem::factory()->create(['title' => 'Milik Orang Lain', 'embedding' => [1.0, 0.0]]);

    $result = validateDraft(draft(), $user);

    expect($result->passed())->toBeFalse()
        ->and($result->feedback())->toContain('[similarity]')->toContain('Jumlah Lama')
        ->not->toContain('Beda')->not->toContain('Milik Orang Lain');
});

test('an embedding outage skips the duplicate check', function () {
    scriptRunner();
    embedderReturns(new ConnectionException('down'));

    $result = validateDraft(draft());

    expect($result->passed())->toBeTrue()
        ->and($result->embedding)->toBeNull()
        ->and($result->warnings)->toBe(['similarity check skipped: embedding failed']);
});

test('a generator over the input cap is told the cap', function () {
    scriptRunner(fn (string $code) => $code === 'GEN'
        ? new RunResult(RunStatus::OutputLimit, str_repeat('1', 100), '', null, 20, 3000)
        : null);

    expect(validateDraft(draft())->feedback())
        ->toContain('test 9: the generator printed more than the 2 MB input cap');
});

test('on an easy problem the naive brute force must pass the large tests in time', function () {
    scriptRunner(fn (string $code, string $stdin) => $code === 'BRUTE' && $stdin === "1000 2000 3000\n"
        ? new RunResult(RunStatus::Timeout, '', '', null, 1000, 3000)
        : null);

    expect(validateDraft(draft())->feedback())
        ->toContain('[difficulty] test 9: this is an easy problem, so the naive brute force must pass every test within the time limit (1000 ms), but it ended with timeout');
});

test('on a medium or hard problem the naive brute force must time out on a large test', function (string $difficulty) {
    scriptRunner();

    expect(validateDraft(draft(['difficulty' => $difficulty]))->feedback())
        ->toContain("[difficulty] the naive brute force passes every large test within the time limit (1000 ms), so the problem is not {$difficulty}");

    scriptRunner(fn (string $code, string $stdin) => $code === 'BRUTE' && $stdin === "1000 2000 3000\n"
        ? new RunResult(RunStatus::Timeout, '', '', null, 1000, 3000)
        : null);

    expect(validateDraft(draft(['difficulty' => $difficulty]))->passed())->toBeTrue();
})->with(['medium', 'hard']);

test('mermaid diagrams are limited per text and must parse', function () {
    scriptRunner();
    $diagram = "```mermaid\ngraph TD\n  A-->B\n```";
    $broken = "```mermaid\ngraph TD\n  A-->\n```";

    expect(validateDraft(draft(['statement_md' => "Soal.\n\n{$diagram}", 'editorial_md' => "Ide.\n\n{$diagram}\n\n{$diagram}"]))->passed())->toBeTrue();

    $feedback = validateDraft(draft([
        'statement_md' => "Soal.\n\n{$diagram}\n\n{$diagram}\n\n{$diagram}",
        'editorial_md' => "Ide.\n\n{$broken}",
    ]))->feedback();

    expect($feedback)->toContain('[diagrams] statement_md has 3 pictures (diagrams and visual blocks); use at most 2')
        ->and($feedback)->toContain('[diagrams] editorial_md picture 1 (```mermaid) does not parse as Mermaid: Parse error on line');
});

test('visual blocks count as pictures and must be drawable', function () {
    scriptRunner();
    $array = "```array\nvalues: 3 1 4\nhighlight: 0-1 ember \"jendela\"\n```";
    $bars = "```bars\nheights: 2 0 2\nwater: 0 2 0\n```";
    $svg = "```svg\n<svg viewBox=\"0 0 100 40\"><rect class=\"block\" x=\"0\" y=\"0\" width=\"10\" height=\"10\"/></svg>\n```";

    expect(validateDraft(draft(['statement_md' => "Soal.\n\n{$array}\n\n{$bars}", 'editorial_md' => "Ide.\n\n{$svg}"]))->passed())->toBeTrue();

    $feedback = validateDraft(draft([
        'statement_md' => "Soal.\n\n```array\nvalues: 3 1\npointer: 5 \"i\"\n```",
        'editorial_md' => "Ide.\n\n```svg\n<svg viewBox=\"0 0 10 10\"><rect style=\"fill:red\"/></svg>\n```",
    ]))->feedback();

    expect($feedback)->toContain('[diagrams] statement_md picture 1 (```array) cannot be drawn: index 5 is outside the array (0–1)')
        ->and($feedback)->toContain('[diagrams] editorial_md picture 1 (```svg) cannot be drawn: attribute style is not allowed');
});

test('diagrams pass when the mermaid check cannot run', function () {
    scriptRunner();
    config(['ai.generation.node_binary' => 'no-such-node-binary']);

    expect(validateDraft(draft(['statement_md' => "Soal.\n\n```mermaid\ngraph TD\n  A-->\n```"]))->passed())->toBeTrue();
});
