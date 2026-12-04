<?php

namespace App\Services\Judging;

use App\Enums\TestVerdict;

/** How one test went. Holds the full texts; callers clip before storing or showing. */
final readonly class TestOutcome
{
    public function __construct(
        public int $position,
        public TestVerdict $verdict,
        public ?int $timeMs,
        public string $input,
        public string $expected,
        public string $actual,
        public string $stderr,
    ) {}

    public function passed(): bool
    {
        return $this->verdict === TestVerdict::Passed;
    }

    /**
     * Everything needed to show this test, cut to Judge::DETAIL_LIMIT.
     *
     * @return array{position: int, verdict: string, input: string, expected: string, actual: string, stderr: string}
     */
    public function detail(): array
    {
        return [
            'position' => $this->position,
            'verdict' => $this->verdict->value,
            'input' => Judge::clip($this->input),
            'expected' => Judge::clip($this->expected),
            'actual' => Judge::clip($this->actual),
            'stderr' => Judge::clip($this->stderr),
        ];
    }
}
