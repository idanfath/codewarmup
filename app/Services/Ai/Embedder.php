<?php

namespace App\Services\Ai;

use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Text embeddings from Vertex (role `embedding`). The AI SDK's Gemini
 * embeddings name the model as "models/x" inside a batch request, which
 * Vertex rejects, so this calls the publisher model directly.
 */
class Embedder
{
    /**
     * @param  list<string>  $texts
     * @param  User|null  $user  who the call is for, for the usage log
     * @return list<list<float>>
     */
    public function embed(array $texts, ?User $user = null): array
    {
        if ($texts === []) {
            return [];
        }

        $model = (string) config('ai.roles.embedding.model');
        $url = rtrim((string) config('ai.providers.vertex.url'), '/')."/publishers/google/models/{$model}:batchEmbedContents";

        $response = Http::timeout(60)->retry(2, 500)->post($url, [
            'requests' => array_map(fn (string $text): array => [
                'content' => ['parts' => [['text' => $text]]],
                'taskType' => 'SEMANTIC_SIMILARITY',
                'outputDimensionality' => (int) config('ai.roles.embedding.dimensions'),
            ], $texts),
        ])->throw();

        // Vertex does not report embedding tokens; about 4 characters per token.
        app(AiUsageRecorder::class)->embedding($model, (int) ceil(array_sum(array_map('mb_strlen', $texts)) / 4), $user);

        return array_map(
            fn (array $embedding): array => array_map('floatval', $embedding['values']),
            $response->json('embeddings'),
        );
    }

    /**
     * Cosine similarity of two vectors of the same length.
     *
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $dot = $normA = $normB = 0.0;

        foreach ($a as $i => $value) {
            $dot += $value * $b[$i];
            $normA += $value * $value;
            $normB += $b[$i] * $b[$i];
        }

        return ($normA === 0.0 || $normB === 0.0) ? 0.0 : $dot / (sqrt($normA) * sqrt($normB));
    }
}
