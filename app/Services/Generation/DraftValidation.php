<?php

namespace App\Services\Generation;

/**
 * Outcome of validating a draft. On a pass it carries what publishing needs:
 * the resolved tests with expected outputs, the time limit and the embedding.
 */
final readonly class DraftValidation
{
    /**
     * @param  list<array{step: string, message: string}>  $failures
     * @param  list<array{input: string, expected_output: string, is_sample: bool, is_small: bool}>  $tests
     * @param  list<float>|null  $embedding
     * @param  list<string>  $warnings
     */
    public function __construct(
        public array $failures,
        public array $tests = [],
        public ?int $timeLimitMs = null,
        public ?array $embedding = null,
        public array $warnings = [],
        /** The AI's starter code when it passed its check; null means the fixed template. */
        public ?string $starterCode = null,
    ) {}

    public function passed(): bool
    {
        return $this->failures === [];
    }

    /**
     * What the agent reads back from submit_problem.
     */
    public function feedback(): string
    {
        if ($this->passed()) {
            return sprintf('Validation passed: %d tests, time limit %d ms.', count($this->tests), $this->timeLimitMs);
        }

        return "Validation failed. Fix every point below and submit again.\n".implode("\n", array_map(
            fn (array $failure): string => "- [{$failure['step']}] {$failure['message']}",
            $this->failures,
        ));
    }

    /**
     * Kept on the job for debugging (SRS 6.4); inputs are left out, they can be large.
     *
     * @return array{passed: bool, failures: list<array{step: string, message: string}>, time_limit_ms: int|null, warnings: list<string>}
     */
    public function toLog(): array
    {
        return [
            'passed' => $this->passed(),
            'failures' => $this->failures,
            'time_limit_ms' => $this->timeLimitMs,
            'warnings' => $this->warnings,
        ];
    }
}
