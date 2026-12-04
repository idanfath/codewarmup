<?php

namespace App\Services\Scoring;

use InvalidArgumentException;

/**
 * The fixed score formula from SRS 6.5 (F-20, NF-02). It runs once, when an
 * attempt ends, and only looks at that attempt.
 *
 * A pass scores at least 55 and a give-up at most 50, so passing always wins.
 */
final class ScoreCalculator
{
    public const PASS_BASE = 100;

    public const GIVE_UP_MAX_BASE = 50;

    /** Cost of opening hint 1, 2 and 3; opening all three costs 30. */
    public const HINT_COSTS = [5, 10, 15];

    public const FAILED_SUBMIT_COST = 3;

    public const FAILED_SUBMIT_MAX_PENALTY = 15;

    /**
     * @param  bool  $passed  every test passed (false = the user gave up)
     * @param  int|null  $bestPassedTests  most tests passed by one submit; null when nothing was submitted
     * @param  int  $totalTests  test cases in the problem
     * @param  int  $hintsOpened  hints opened during the attempt (0-3)
     * @param  int  $failedSubmits  submits that did not pass every test; the final passing submit is not one
     */
    public function calculate(
        bool $passed,
        ?int $bestPassedTests,
        int $totalTests,
        int $hintsOpened,
        int $failedSubmits,
    ): ScoreBreakdown {
        if ($totalTests < 1 || $hintsOpened < 0 || $failedSubmits < 0
            || ($bestPassedTests !== null && ($bestPassedTests < 0 || $bestPassedTests > $totalTests))) {
            throw new InvalidArgumentException('Attempt data is out of range.');
        }

        $base = $passed
            ? self::PASS_BASE
            : $this->giveUpBase($bestPassedTests, $totalTests);

        $hintPenalty = array_sum(array_slice(self::HINT_COSTS, 0, $hintsOpened));
        $submitPenalty = min(self::FAILED_SUBMIT_MAX_PENALTY, $failedSubmits * self::FAILED_SUBMIT_COST);

        return new ScoreBreakdown(
            passed: $passed,
            base: $base,
            hintPenalty: $hintPenalty,
            submitPenalty: $submitPenalty,
            total: max(0, $base - $hintPenalty - $submitPenalty),
        );
    }

    private function giveUpBase(?int $bestPassedTests, int $totalTests): int
    {
        if ($bestPassedTests === null) {
            return 0;
        }

        return (int) round(self::GIVE_UP_MAX_BASE * $bestPassedTests / $totalTests);
    }
}
