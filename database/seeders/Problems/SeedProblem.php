<?php

namespace Database\Seeders\Problems;

/**
 * A hand-written problem for local testing until the AI generator exists.
 * Expected outputs come from solve(), a PHP port of the reference solution;
 * problems:verify-seeds checks the Python reference gives the same output.
 */
abstract class SeedProblem
{
    /**
     * Problem columns except user_id.
     *
     * @return array<string, mixed>
     */
    abstract public function attributes(): array;

    /**
     * Small inputs, in order. The first two are shown as examples.
     *
     * @return list<string>
     */
    abstract public function smallInputs(): array;

    /**
     * Large inputs, generated with a fixed seed so every run gives the same.
     *
     * @return list<string>
     */
    abstract public function largeInputs(): array;

    abstract public function solve(string $input): string;

    /**
     * @return list<array{input: string, expected_output: string, is_sample: bool, is_small: bool}>
     */
    public function testCases(): array
    {
        $cases = [];

        foreach ($this->smallInputs() as $i => $input) {
            $cases[] = ['input' => $input, 'is_sample' => $i < 2, 'is_small' => true];
        }

        foreach ($this->largeInputs() as $input) {
            $cases[] = ['input' => $input, 'is_sample' => false, 'is_small' => false];
        }

        return array_map(
            fn (array $case) => $case + ['expected_output' => $this->solve($case['input'])],
            $cases,
        );
    }

    /**
     * @param  list<int|string>  $values
     */
    protected static function line(array $values): string
    {
        return implode(' ', $values)."\n";
    }

    /**
     * @return list<int>
     */
    protected static function randomInts(int $seed, int $count, int $min, int $max): array
    {
        mt_srand($seed);
        $values = [];

        for ($i = 0; $i < $count; $i++) {
            $values[] = mt_rand($min, $max);
        }

        mt_srand();

        return $values;
    }

    /**
     * @return list<int>
     */
    protected static function ints(string $input): array
    {
        return array_map('intval', preg_split('/\s+/', trim($input)));
    }
}
