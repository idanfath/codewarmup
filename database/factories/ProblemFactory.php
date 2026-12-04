<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Problem>
 */
class ProblemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => 'Jumlah Dua Bilangan',
            'difficulty' => Difficulty::Easy,
            'topics' => ['math'],
            'idea_summary' => 'Cetak jumlah dua bilangan bulat.',
            'statement_md' => "Diberikan dua bilangan bulat **a** dan **b**. Cetak a + b.\n\n## Format Input\nSatu baris: a dan b.\n\n## Format Output\nSatu bilangan bulat.",
            'hints' => ['Baca dua bilangan.', 'Jumlahkan.', 'Cetak hasilnya.'],
            'editorial_md' => 'Baca a dan b, cetak a + b.',
            'reference_solution' => "a, b = map(int, input().split())\nprint(a + b)\n",
            'brute_force_solution' => null,
            'time_limit_ms' => 1000,
        ];
    }

    /**
     * Adds test cases for a + b; the first two are samples.
     */
    public function withTests(int $count = 4): static
    {
        return $this->afterCreating(function (Problem $problem) use ($count) {
            $problem->testCases()->createMany(array_map(fn (int $i) => [
                'position' => $i,
                'input' => "{$i} ".($i * 10)."\n",
                'expected_output' => ($i * 11)."\n",
                'is_sample' => $i <= 2,
                'is_small' => true,
            ], range(1, $count)));
        });
    }
}
