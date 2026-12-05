<?php

namespace Database\Factories;

use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageLog>
 */
class AiUsageLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'feature' => AiFeature::Review,
            'model' => 'gemini-3.8-flash',
            'input_tokens' => 4000,
            'cached_tokens' => 0,
            'output_tokens' => 600,
            'thinking_tokens' => 200,
            'cost_usd' => 0.00525,
            'created_at' => now(),
        ];
    }
}
