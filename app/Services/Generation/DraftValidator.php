<?php

namespace App\Services\Generation;

use App\Enums\Difficulty;
use App\Enums\ProgrammingLanguage;
use App\Models\User;
use App\Services\Ai\Embedder;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;
use App\Services\Judging\OutputMatcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * Deterministic checks on a generated problem (SRS 6.4), no AI involved:
 * structure, generated inputs, reference on every test (twice, for
 * determinism), brute force on the small tests, time limit, hints and the
 * duplicate check. Every failure comes back with enough detail for the
 * agent to fix it.
 */
class DraftValidator
{
    public const MIN_TESTS = 8;

    public const MAX_TESTS = 15;

    public const MIN_SMALL_TESTS = 5;

    public const SAMPLE_COUNT = 2;

    public const HINT_COUNT = 3;

    /** A reference line at least this long, found in a hint, counts as copied code. */
    private const COPIED_LINE_LENGTH = 20;

    /** Longest excerpt of an input or output quoted back to the agent. */
    private const CLIP = 300;

    public function __construct(
        private readonly CodeRunner $runner,
        private readonly Embedder $embedder,
        private readonly MermaidChecker $mermaid,
        private readonly VisualChecker $visuals,
    ) {}

    /**
     * @throws RunnerUnavailable when Piston cannot be reached
     */
    public function validate(ProblemDraft $draft, User $user): DraftValidation
    {
        $failures = $this->structure($draft);

        if ($failures !== []) {
            return new DraftValidation($failures);
        }

        $failures = [...$this->hints($draft), ...$this->diagrams($draft)];
        [$tests, $timeLimitMs, $codeFailures] = $this->runTests($draft);
        [$embedding, $similarityFailures, $warnings] = $this->similarity($draft, $user);
        $failures = [...$failures, ...$codeFailures, ...$similarityFailures];
        $starterCode = null;

        if ($failures === []) {
            [$starterCode, $starterWarning] = $this->starter($draft, $tests, (int) $timeLimitMs);
            $warnings = array_values(array_filter([...$warnings, $starterWarning]));
        }

        return new DraftValidation(
            failures: $failures,
            tests: $tests,
            timeLimitMs: $timeLimitMs,
            embedding: $embedding,
            warnings: $warnings,
            starterCode: $starterCode,
        );
    }

    /**
     * Step 1: required fields, 3 hints, 8–15 tests, at least 5 small.
     *
     * @return list<array{step: string, message: string}>
     */
    private function structure(ProblemDraft $draft): array
    {
        $problems = [];

        foreach ([
            'title' => $draft->title,
            'idea_summary' => $draft->ideaSummary,
            'statement_md' => $draft->statementMd,
            'editorial_md' => $draft->editorialMd,
            'reference_solution' => trim($draft->referenceSolution),
            'brute_force_solution' => trim($draft->bruteForceSolution),
        ] as $field => $value) {
            if ($value === '') {
                $problems[] = "{$field} is empty.";
            }
        }

        if ($draft->difficulty === null) {
            $problems[] = 'difficulty must be one of easy, medium, hard.';
        }

        if ($draft->topics === []) {
            $problems[] = 'topics needs at least one topic.';
        }

        if (count($draft->hints) !== self::HINT_COUNT || in_array('', $draft->hints, true)) {
            $problems[] = sprintf('hints needs exactly %d non-empty hints (got %d).', self::HINT_COUNT, count($draft->hints));
        }

        $count = count($draft->tests);

        if ($count < self::MIN_TESTS || $count > self::MAX_TESTS) {
            $problems[] = sprintf('tests needs %d to %d tests (got %d).', self::MIN_TESTS, self::MAX_TESTS, $count);
        }

        $small = count(array_filter($draft->tests, fn (DraftTest $test): bool => $test->small));

        if ($small < self::MIN_SMALL_TESTS) {
            $problems[] = sprintf('at least %d tests must be marked small (got %d).', self::MIN_SMALL_TESTS, $small);
        }

        foreach ($draft->tests as $i => $test) {
            $number = $i + 1;

            if (($test->input === null) === ($test->generator === null)) {
                $problems[] = "test {$number} needs exactly one of input or generator.";
            }

            if ($i < self::SAMPLE_COUNT && ! $test->small) {
                $problems[] = "test {$number} is shown as an example, so it must be small.";
            }
        }

        return array_map(fn (string $message): array => ['step' => 'structure', 'message' => $message], $problems);
    }

    /**
     * Step 7: at most a couple of pictures per text (Mermaid diagrams and
     * ```array, ```grid, ```bars or ```svg blocks), each one valid. When a
     * check cannot run (no Node), the pictures are let through: the page
     * shows a notice in place of one that fails to render.
     *
     * @return list<array{step: string, message: string}>
     */
    private function diagrams(ProblemDraft $draft): array
    {
        $max = (int) config('ai.generation.max_diagrams');
        $failures = [];
        $charts = [];
        $visuals = [];

        foreach (['statement_md' => $draft->statementMd, 'editorial_md' => $draft->editorialMd] as $field => $text) {
            preg_match_all('/^[ \t]*```(mermaid|array|grid|bars|svg)[ \t]*\n(.*?)^[ \t]*```[ \t]*$/ms', $text, $matches, PREG_SET_ORDER);

            if (count($matches) > $max) {
                $failures[] = ['step' => 'diagrams', 'message' => sprintf('%s has %d pictures (diagrams and visual blocks); use at most %d, only where they really help.', $field, count($matches), $max)];
            }

            foreach ($matches as $i => [, $kind, $source]) {
                $where = sprintf('%s picture %d (```%s)', $field, $i + 1, $kind);

                if ($kind === 'mermaid') {
                    $charts[] = ['where' => $where, 'chart' => $source];
                } else {
                    $visuals[] = ['where' => $where, 'kind' => $kind, 'source' => $source];
                }
            }
        }

        foreach ($this->mermaid->check(array_column($charts, 'chart')) ?? [] as $i => $error) {
            if ($error !== null) {
                $failures[] = ['step' => 'diagrams', 'message' => "{$charts[$i]['where']} does not parse as Mermaid: {$error}"];
            }
        }

        $blocks = array_map(fn (array $visual): array => ['kind' => $visual['kind'], 'source' => $visual['source']], $visuals);

        foreach ($this->visuals->check($blocks) ?? [] as $i => $error) {
            if ($error !== null) {
                $failures[] = ['step' => 'diagrams', 'message' => "{$visuals[$i]['where']} cannot be drawn: {$error}"];
            }
        }

        return $failures;
    }

    /**
     * Step 8: no code block in a hint, and no long line copied from the reference.
     *
     * @return list<array{step: string, message: string}>
     */
    private function hints(ProblemDraft $draft): array
    {
        $referenceLines = array_filter(
            array_map('trim', explode("\n", $draft->referenceSolution)),
            fn (string $line): bool => mb_strlen($line) >= self::COPIED_LINE_LENGTH,
        );
        $failures = [];

        foreach ($draft->hints as $i => $hint) {
            $number = $i + 1;

            if (preg_match('/^\s*(```|~~~)/m', $hint)) {
                $failures[] = ['step' => 'hints', 'message' => "hint {$number} contains a code block; describe the idea in words."];

                continue;
            }

            foreach ($referenceLines as $line) {
                if (str_contains($hint, $line)) {
                    $failures[] = ['step' => 'hints', 'message' => "hint {$number} copies reference code (\"{$line}\"); describe the idea in words."];

                    break;
                }
            }
        }

        return $failures;
    }

    /**
     * Steps 2–4 and 6: resolve inputs, run the reference twice, the brute
     * force on small tests, and derive the time limit.
     *
     * @return array{0: list<array{input: string, expected_output: string, is_sample: bool, is_small: bool}>, 1: int|null, 2: list<array{step: string, message: string}>}
     */
    private function runTests(ProblemDraft $draft): array
    {
        [$inputs, $failures] = $this->resolveInputs($draft);

        if ($failures !== []) {
            return [[], null, $failures];
        }

        $limit = (int) config('ai.generation.reference_time_limit_ms');
        $first = $this->runner->runMany($draft->language, $draft->referenceSolution, $inputs, $limit);

        foreach ($first as $i => $result) {
            if ($failure = $this->referenceFailure($result, $i, $inputs[$i], $limit)) {
                $failures[] = $failure;
            }
        }

        if ($failures !== []) {
            return [[], null, $failures];
        }

        $second = $this->runner->runMany($draft->language, $draft->referenceSolution, $inputs, $limit);

        foreach ($second as $i => $result) {
            if ($result->status !== RunStatus::Ok || OutputMatcher::normalize($result->stdout) !== OutputMatcher::normalize($first[$i]->stdout)) {
                $failures[] = ['step' => 'determinism', 'message' => sprintf(
                    'test %d: the reference gave a different output on a second run. Remove randomness, time and set/dict-order dependence.',
                    $i + 1,
                )];
            }
        }

        if ($failures !== []) {
            return [[], null, $failures];
        }

        $failures = $this->bruteForce($draft, $inputs, $first);

        $slowest = max(array_map(fn (RunResult $result): int => $result->timeMs ?? 0, [...$first, ...$second]));
        $timeLimitMs = max(1000, 3 * $slowest);

        if ($failures === []) {
            $failures = $this->difficulty($draft, $inputs, $first, $timeLimitMs);
        }

        $tests = array_map(fn (int $i): array => [
            'input' => $inputs[$i],
            'expected_output' => $first[$i]->stdout,
            'is_sample' => $i < self::SAMPLE_COUNT,
            'is_small' => $draft->tests[$i]->small,
        ], array_keys($inputs));

        return [$tests, $timeLimitMs, $failures];
    }

    /**
     * Literal inputs as given; generator scripts run on Piston with a raised
     * output cap, and what they print becomes the input.
     *
     * @return array{0: list<string>, 1: list<array{step: string, message: string}>}
     */
    private function resolveInputs(ProblemDraft $draft): array
    {
        $maxBytes = (int) config('ai.generation.max_input_bytes');
        $generatorRunner = $this->runner->withOutputLimit($maxBytes);
        $inputs = [];
        $failures = [];

        foreach ($draft->tests as $i => $test) {
            $number = $i + 1;

            if ($test->generator === null) {
                $input = (string) $test->input;
            } else {
                $result = $generatorRunner->run(ProgrammingLanguage::Python, $test->generator);

                if ($result->status === RunStatus::OutputLimit) {
                    $failures[] = ['step' => 'generator', 'message' => "test {$number}: the generator printed more than the ".$this->inputCapLabel().' input cap. Lower the limits in the statement or the size of this test.'];

                    continue;
                }

                if ($result->status !== RunStatus::Ok) {
                    $failures[] = ['step' => 'generator', 'message' => "test {$number}: the generator script ended with {$result->status->value}. ".$this->clip($result->stderr)];

                    continue;
                }

                $input = $result->stdout;
            }

            if (strlen($input) > $maxBytes) {
                $failures[] = ['step' => 'generator', 'message' => sprintf('test %d: the input is over %d bytes.', $number, $maxBytes)];
            }

            $inputs[] = $input !== '' && ! str_ends_with($input, "\n") ? $input."\n" : $input;
        }

        return [$inputs, $failures];
    }

    /**
     * @return array{step: string, message: string}|null
     */
    private function referenceFailure(RunResult $result, int $i, string $input, int $limit): ?array
    {
        $where = sprintf('test %d (input: %s)', $i + 1, $this->clip($input));

        return match (true) {
            $result->status === RunStatus::Timeout => ['step' => 'reference', 'message' => "{$where}: the reference took over {$limit} ms. It must be faster, or the input smaller."],
            $result->status === RunStatus::OutputLimit => ['step' => 'reference', 'message' => "{$where}: the reference printed over the output cap (64 KB). Make the expected output shorter."],
            $result->status !== RunStatus::Ok => ['step' => 'reference', 'message' => "{$where}: the reference ended with {$result->status->value}. ".$this->clip($result->stderr)],
            trim($result->stdout) === '' => ['step' => 'reference', 'message' => "{$where}: the reference printed nothing."],
            default => null,
        };
    }

    /**
     * Step 4: on small tests the brute force must print what the reference printed.
     *
     * @param  list<string>  $inputs
     * @param  list<RunResult>  $reference
     * @return list<array{step: string, message: string}>
     */
    private function bruteForce(ProblemDraft $draft, array $inputs, array $reference): array
    {
        $small = array_keys(array_filter($draft->tests, fn (DraftTest $test): bool => $test->small));
        $results = $this->runner->runMany(
            $draft->language,
            $draft->bruteForceSolution,
            array_map(fn (int $i): string => $inputs[$i], $small),
            (int) config('services.piston.max_run_timeout_ms', 10000),
        );
        $failures = [];

        foreach ($small as $k => $i) {
            $result = $results[$k];
            $where = sprintf('test %d (input: %s)', $i + 1, $this->clip($inputs[$i]));

            if ($result->status !== RunStatus::Ok) {
                $failures[] = ['step' => 'brute_force', 'message' => "{$where}: the brute force ended with {$result->status->value}. ".$this->clip($result->stderr)
                    .($result->status === RunStatus::Timeout ? ' Small tests must be small enough for the brute force.' : '')];
            } elseif (! OutputMatcher::matches($reference[$i]->stdout, $result->stdout)) {
                $failures[] = ['step' => 'brute_force', 'message' => sprintf(
                    '%s: reference printed %s but brute force printed %s. One of them is wrong.',
                    $where, $this->clip($reference[$i]->stdout), $this->clip($result->stdout),
                )];
            }
        }

        return $failures;
    }

    /**
     * Step 5: the limits must match the difficulty. The brute force runs on
     * the large tests under the problem's time limit: on an easy problem the
     * naive solution passes every one; on medium and hard it must be too slow
     * on at least one, so the efficient idea is really needed.
     *
     * @param  list<string>  $inputs
     * @param  list<RunResult>  $reference
     * @return list<array{step: string, message: string}>
     */
    private function difficulty(ProblemDraft $draft, array $inputs, array $reference, int $timeLimitMs): array
    {
        $large = array_keys(array_filter($draft->tests, fn (DraftTest $test): bool => ! $test->small));
        $results = $large === [] ? [] : $this->runner->runMany(
            $draft->language,
            $draft->bruteForceSolution,
            array_map(fn (int $i): string => $inputs[$i], $large),
            $timeLimitMs,
        );

        if ($draft->difficulty === Difficulty::Easy) {
            foreach ($large as $k => $i) {
                $result = $results[$k];

                if ($result->status !== RunStatus::Ok || ! OutputMatcher::matches($reference[$i]->stdout, $result->stdout)) {
                    return [['step' => 'difficulty', 'message' => sprintf(
                        'test %d: this is an easy problem, so the naive brute force must pass every test within the time limit (%d ms), but it ended with %s. '
                        .'Lower the limits in the statement and the large tests (for example N up to 1000), or make the problem medium.',
                        $i + 1, $timeLimitMs, $result->status === RunStatus::Ok ? 'a wrong answer' : $result->status->value,
                    )]];
                }
            }

            return [];
        }

        foreach ($results as $result) {
            if ($result->status === RunStatus::Timeout) {
                return [];
            }
        }

        return [['step' => 'difficulty', 'message' => sprintf(
            'the naive brute force passes every large test within the time limit (%d ms), so the problem is not %s. '
            .'Raise the limits and add large tests where it times out, or make the problem easy.',
            $timeLimitMs, $draft->difficulty?->value,
        )]];
    }

    /**
     * Step 10: the AI's starter code, checked on the small tests. It must
     * run (compile, no crash, in time) and must not already solve them. A
     * starter that fails is dropped, not the problem: the editor then opens
     * with the fixed template.
     *
     * @param  list<array{input: string, expected_output: string, is_sample: bool, is_small: bool}>  $tests
     * @return array{0: string|null, 1: string|null} the starter to keep, and why it was dropped
     */
    private function starter(ProblemDraft $draft, array $tests, int $timeLimitMs): array
    {
        if (trim($draft->starterCode) === '') {
            return [null, null];
        }

        $small = array_values(array_filter($tests, fn (array $test): bool => $test['is_small']));
        $results = $this->runner->runMany($draft->language, $draft->starterCode, array_column($small, 'input'), $timeLimitMs);
        $solved = true;

        foreach ($results as $k => $result) {
            if ($result->status !== RunStatus::Ok) {
                return [null, "starter_code ended with {$result->status->value} on a small test, so the fixed template is used. ".$this->clip($result->stderr)];
            }

            $solved = $solved && OutputMatcher::matches($small[$k]['expected_output'], $result->stdout);
        }

        if ($solved) {
            return [null, 'starter_code already solves the small tests, so the fixed template is used. A starter only reads the input.'];
        }

        return [$draft->starterCode, null];
    }

    /**
     * Step 9: the draft must not be near an existing problem of this user.
     * An embedding outage skips the check rather than failing the draft.
     *
     * @return array{0: list<float>|null, 1: list<array{step: string, message: string}>, 2: list<string>}
     */
    private function similarity(ProblemDraft $draft, User $user): array
    {
        try {
            [$embedding] = $this->embedder->embed([$draft->embeddingText()], $user);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return [null, [], ['similarity check skipped: embedding failed']];
        }

        $threshold = (float) config('ai.generation.similarity_threshold');
        $similar = [];

        $user->problems()->whereNotNull('embedding')->select(['id', 'title', 'embedding'])
            ->each(function ($problem) use ($embedding, $threshold, &$similar): void {
                if (Embedder::cosine($embedding, $problem->embedding) >= $threshold) {
                    $similar[] = $problem->title;
                }
            });

        $failures = $similar === [] ? [] : [[
            'step' => 'similarity',
            'message' => 'too close to the user\'s earlier problem(s): '.implode('; ', $similar).'. Change the idea or the constraints.',
        ]];

        return [$embedding, $failures, []];
    }

    private function clip(string $text): string
    {
        $text = trim($text);

        return mb_strlen($text) > self::CLIP ? mb_substr($text, 0, self::CLIP).'…' : $text;
    }

    /**
     * The largest test input, for messages: "2 MB".
     */
    public static function inputCapLabel(): string
    {
        return round((int) config('ai.generation.max_input_bytes') / 1024 / 1024, 1).' MB';
    }
}
