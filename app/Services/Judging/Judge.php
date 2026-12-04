<?php

namespace App\Services\Judging;

use App\Enums\ProgrammingLanguage;
use App\Enums\TestVerdict;
use App\Models\TestCase;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;

/**
 * Runs code on a problem's tests and gives each one a verdict (SRS 6.5).
 * No AI and nothing stored: saving snapshots is the caller's job.
 */
final class Judge
{
    /** Longest input/output text kept for showing a failed test. */
    public const DETAIL_LIMIT = 2000;

    public function __construct(private readonly CodeRunner $runner) {}

    /**
     * The limit a run gets: the problem's limit plus the language's start-up
     * allowance (docs/design/attempt-spec.md, "Time limit per language").
     */
    public static function timeLimitFor(int $problemLimitMs, ProgrammingLanguage $language): int
    {
        return $problemLimitMs + $language->startupAllowanceMs();
    }

    /**
     * @param  iterable<TestCase>  $tests
     *
     * @throws RunnerUnavailable
     */
    public function judge(ProgrammingLanguage $language, string $code, iterable $tests, int $problemLimitMs): Judgement
    {
        $tests = array_values(is_array($tests) ? $tests : iterator_to_array($tests));

        $runs = $this->runner->runMany(
            $language,
            $code,
            array_map(fn (TestCase $test): string => $test->input, $tests),
            self::timeLimitFor($problemLimitMs, $language),
        );

        $results = [];

        foreach ($tests as $i => $test) {
            $run = $runs[$i];
            $verdict = $this->verdict($run, $test->expected_output);

            $results[] = new TestOutcome(
                position: $test->position,
                verdict: $verdict,
                timeMs: $run->timeMs,
                input: $test->input,
                expected: $test->expected_output,
                actual: $run->stdout,
                stderr: $run->stderr,
            );
        }

        return new Judgement($results);
    }

    private function verdict(RunResult $run, string $expected): TestVerdict
    {
        return match ($run->status) {
            RunStatus::CompileError => TestVerdict::CompileError,
            RunStatus::Timeout => TestVerdict::Timeout,
            RunStatus::RuntimeError, RunStatus::MemoryLimit => TestVerdict::RuntimeError,
            RunStatus::OutputLimit => TestVerdict::Wrong,
            RunStatus::Ok => OutputMatcher::matches($expected, $run->stdout)
                ? TestVerdict::Passed
                : TestVerdict::Wrong,
        };
    }

    /** Cuts long text for display; a cut ends with "…". */
    public static function clip(string $text): string
    {
        return mb_strlen($text) > self::DETAIL_LIMIT
            ? mb_substr($text, 0, self::DETAIL_LIMIT)."\n…"
            : $text;
    }
}
