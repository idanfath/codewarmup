<?php

namespace Database\Factories;

use App\Enums\AttemptStatus;
use App\Enums\ProgrammingLanguage;
use App\Models\Attempt;
use App\Models\Problem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attempt>
 */
class AttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'user_id' => fn (array $attributes) => Problem::query()->find($attributes['problem_id'])->user_id,
            'number' => 1,
            'status' => AttemptStatus::Running,
            'language' => ProgrammingLanguage::Python,
            'drafts' => null,
            'started_at' => now(),
        ];
    }

    public function passed(int $score = 100): static
    {
        return $this->state(fn () => [
            'status' => AttemptStatus::Passed,
            'score' => $score,
            'finished_at' => now(),
        ]);
    }

    public function gaveUp(int $score = 0): static
    {
        return $this->state(fn () => [
            'status' => AttemptStatus::GaveUp,
            'score' => $score,
            'finished_at' => now(),
        ]);
    }
}
