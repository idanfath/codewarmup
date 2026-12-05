<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Laravel\Ai\Responses\Data\TextUsage;
use Throwable;

/**
 * Writes one row per paid AI call with its estimated cost from
 * config('ai.pricing'). Logging never breaks the call it describes: a
 * failure is reported and dropped.
 */
class AiUsageRecorder
{
    public function text(AiFeature $feature, string $model, TextUsage $usage, ?User $user, ?Model $subject = null, int $webSearches = 0): void
    {
        $price = $this->textPrice($model);
        $cached = min($usage->cacheReadInputTokens ?? 0, $usage->inputTokens);

        $cost = ($usage->inputTokens - $cached) * $price['input'] / 1_000_000
            + $cached * $price['cached'] / 1_000_000
            + $usage->outputTokens * $price['output'] / 1_000_000
            + $webSearches * (float) config('ai.pricing.web_search');

        $this->write($feature, $model, $user, $subject, $cost, [
            'input_tokens' => $usage->inputTokens,
            'cached_tokens' => $cached,
            'output_tokens' => $usage->outputTokens,
            'thinking_tokens' => $usage->reasoningTokens ?? 0,
            'web_searches' => $webSearches,
        ]);
    }

    public function embedding(string $model, int $inputTokens, ?User $user, ?Model $subject = null): void
    {
        $this->text(AiFeature::Embedding, $model, new TextUsage($inputTokens, 0), $user, $subject);
    }

    public function transcription(string $model, float $seconds, ?User $user): void
    {
        $billed = max($seconds, (float) config('ai.pricing.transcription_min_seconds'));
        $perHour = (float) (config('ai.pricing.transcription')[$model] ?? 0);

        $this->write(AiFeature::Transcription, $model, $user, null, $billed / 3600 * $perHour, ['audio_seconds' => round($seconds, 2)]);
    }

    public function materialParse(string $tier, int $pages, ?User $user, ?Model $subject = null): void
    {
        $credits = $pages * (int) (config('ai.pricing.material_parse.credits_per_page')[$tier] ?? 0);

        $this->write(AiFeature::MaterialParse, "llamaparse-{$tier}", $user, $subject, $credits * (float) config('ai.pricing.material_parse.per_credit'), ['pages' => $pages]);
    }

    /**
     * The newest listed price whose start date has passed.
     *
     * @return array{input: float, cached: float, output: float}
     */
    public function textPrice(string $model): array
    {
        // Model names hold dots, so they are looked up in the array, not by config's dot path.
        $price = collect(config('ai.pricing.text')[$model] ?? [])
            ->filter(fn (array $price): bool => $price['from'] === null || now()->gte($price['from']))
            ->last();

        return [
            'input' => (float) ($price['input'] ?? 0),
            'cached' => (float) ($price['cached'] ?? 0),
            'output' => (float) ($price['output'] ?? 0),
        ];
    }

    /**
     * @param  array<string, int|float>  $numbers
     */
    private function write(AiFeature $feature, string $model, ?User $user, ?Model $subject, float $cost, array $numbers): void
    {
        try {
            AiUsageLog::query()->create([
                'user_id' => $user?->id,
                'feature' => $feature,
                'model' => $model,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'cost_usd' => round($cost, 6),
                'tester' => $user?->isTester() ?? false,
                'created_at' => now(),
                ...$numbers,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
