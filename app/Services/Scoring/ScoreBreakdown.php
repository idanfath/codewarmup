<?php

namespace App\Services\Scoring;

/**
 * One attempt's score and how it was reached (SRS 6.5). Stored as the
 * attempt's score_breakdown, shown on the review page and given to the AI so
 * it can explain the score.
 */
final readonly class ScoreBreakdown
{
    public function __construct(
        public bool $passed,
        /** 100 when every test passed, otherwise the give-up base. */
        public int $base,
        /** Points taken for opened hints, as a positive number. */
        public int $hintPenalty,
        /** Points taken for failed submits, as a positive number. */
        public int $submitPenalty,
        public int $total,
    ) {}

    /**
     * @return array{passed: bool, base: int, hint_penalty: int, submit_penalty: int, total: int}
     */
    public function toArray(): array
    {
        return [
            'passed' => $this->passed,
            'base' => $this->base,
            'hint_penalty' => $this->hintPenalty,
            'submit_penalty' => $this->submitPenalty,
            'total' => $this->total,
        ];
    }
}
