<?php

namespace App\Services\Ai;

use Generator;
use Laravel\Ai\Gateway\Gemini\GeminiGateway;

/**
 * The SDK's Gemini gateway, adjusted for Vertex AI: Vertex streams thought
 * summaries as `{"delta": {"content": {"text": ...}}}` without the
 * `"type": "thought_summary"` the Gemini API sends, so the SDK would drop
 * them. The type is added back before the SDK reads the event.
 */
class VertexGeminiGateway extends GeminiGateway
{
    protected function parseServerSentEvents($streamBody): Generator
    {
        foreach (parent::parseServerSentEvents($streamBody) as $data) {
            if (is_array($data['delta'] ?? null) && ! isset($data['delta']['type']) && isset($data['delta']['content']['text'])) {
                $data['delta']['type'] = 'thought_summary';
            }

            yield $data;
        }
    }
}
