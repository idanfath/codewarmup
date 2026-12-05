<?php

namespace Database\Factories;

use App\Enums\GenerationStatus;
use App\Models\GenerationJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GenerationJob>
 */
class GenerationJobFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => GenerationStatus::Queued,
            'description' => 'Soal linked list: hapus semua node bernilai x.',
        ];
    }

    public function status(GenerationStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function awaitingAnswer(): static
    {
        $questions = [['question' => 'Bahasa apa yang dipakai di kelasmu?', 'options' => [
            ['label' => 'Python', 'description' => null],
            ['label' => 'C++', 'description' => 'Pakai pointer.'],
        ]]];

        return $this->state(fn () => [
            'status' => GenerationStatus::AwaitingAnswer,
            'questions' => $questions,
            'question_rounds' => [['questions' => $questions, 'answers' => null]],
            'answer_deadline' => now()->addMinutes(30),
            'conversation_id' => fake()->uuid(),
        ]);
    }
}
