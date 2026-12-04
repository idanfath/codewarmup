<?php

namespace App\Services\Judging;

/** The verdicts of one submit, in test order. */
final readonly class Judgement
{
    /**
     * @param  list<TestOutcome>  $outcomes
     */
    public function __construct(public array $outcomes) {}

    public function passedCount(): int
    {
        return count(array_filter($this->outcomes, fn (TestOutcome $outcome): bool => $outcome->passed()));
    }

    public function total(): int
    {
        return count($this->outcomes);
    }

    public function passedAll(): bool
    {
        return $this->passedCount() === $this->total();
    }

    public function firstFailure(): ?TestOutcome
    {
        foreach ($this->outcomes as $outcome) {
            if (! $outcome->passed()) {
                return $outcome;
            }
        }

        return null;
    }

    /**
     * What a snapshot keeps per test: no inputs or outputs.
     *
     * @return list<array{verdict: string, time_ms: int|null}>
     */
    public function testResults(): array
    {
        return array_map(fn (TestOutcome $outcome): array => [
            'verdict' => $outcome->verdict->value,
            'time_ms' => $outcome->timeMs,
        ], $this->outcomes);
    }
}
