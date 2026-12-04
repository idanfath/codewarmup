<?php

namespace Database\Factories;

use App\Enums\ReviewMessageRole;
use App\Enums\ReviewMessageStatus;
use App\Models\Attempt;
use App\Models\ReviewMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewMessage>
 */
class ReviewMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attempt_id' => Attempt::factory(),
            'role' => ReviewMessageRole::Assistant,
            'content' => fake()->paragraph(),
            'status' => ReviewMessageStatus::Done,
        ];
    }

    public function fromUser(): static
    {
        return $this->state(['role' => ReviewMessageRole::User, 'suggestions' => null]);
    }

    public function streaming(): static
    {
        return $this->state(['status' => ReviewMessageStatus::Streaming, 'content' => '']);
    }
}
