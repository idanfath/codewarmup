<?php

use App\Services\Ai\Embedder;
use App\Services\Ai\ModelRole;
use App\Services\Ai\VertexAccessToken;
use App\Services\Ai\VertexGeminiGateway;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Ai;

beforeEach(function () {
    $this->app->instance(VertexAccessToken::class, new class extends VertexAccessToken
    {
        public function get(): string
        {
            return 'test-token';
        }
    });

    config(['ai.providers.vertex.url' => 'https://aiplatform.googleapis.com/v1/projects/p/locations/global/']);
});

test('requests to vertex carry the service account token', function () {
    Http::fake();

    Http::post('https://aiplatform.googleapis.com/v1/projects/p/locations/global/interactions', []);
    Http::post('https://api.groq.com/openai/v1/audio/transcriptions', []);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'aiplatform')
        && $request->header('Authorization') === ['Bearer test-token']);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'groq')
        && ! $request->hasHeader('Authorization'));
});

test('the embedder asks vertex for the configured model and dimensions', function () {
    config(['ai.roles.embedding.model' => 'gemini-embedding-2', 'ai.roles.embedding.dimensions' => 3]);
    Http::fake(['*' => Http::response(['embeddings' => [['values' => [1, 0, 0]], ['values' => [0, 1, 0]]]])]);

    $vectors = app(Embedder::class)->embed(['a', 'b']);

    expect($vectors)->toBe([[1.0, 0.0, 0.0], [0.0, 1.0, 0.0]]);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), 'publishers/google/models/gemini-embedding-2:batchEmbedContents')
        && $request['requests'][0]['outputDimensionality'] === 3
        && $request['requests'][1]['content']['parts'][0]['text'] === 'b');
});

test('cosine similarity', function () {
    expect(Embedder::cosine([1, 0], [1, 0]))->toEqual(1.0)
        ->and(Embedder::cosine([1, 0], [0, 1]))->toEqual(0.0)
        ->and(Embedder::cosine([0, 0], [1, 0]))->toEqual(0.0);
});

test('model roles read model and thinking level from config', function () {
    config(['ai.roles.generate.model' => 'gemini-4-neon', 'ai.roles.generate.thinking' => 'xhigh', 'ai.roles.chat.thinking' => null]);

    expect(ModelRole::Generate->model())->toBe('gemini-4-neon')
        ->and(ModelRole::Generate->providerOptions())->toBe(['generation_config' => ['thinking_level' => 'xhigh', 'thinking_summaries' => 'auto']])
        ->and(ModelRole::Chat->providerOptions())->toBe([]);
});

test('thought summaries streamed by Vertex without a delta type reach the SDK as reasoning', function () {
    $gateway = new class(app('events')) extends VertexGeminiGateway
    {
        public function events(string $sse): array
        {
            return iterator_to_array($this->parseServerSentEvents(Utils::streamFor($sse)), false);
        }
    };

    $events = $gateway->events(implode("\n", [
        'data: {"index":0,"delta":{"content":{"text":"**Memilih ide**"}},"event_type":"step.delta"}',
        'data: {"index":0,"delta":{"signature":"abc"},"event_type":"step.delta"}',
        'data: {"index":1,"delta":{"text":"Jawaban","type":"text"},"event_type":"step.delta"}',
        '',
    ]));

    expect(array_column(array_column($events, 'delta'), 'type'))->toBe(['thought_summary', 'text'])
        ->and($events[1]['delta'])->toBe(['signature' => 'abc']);
});

test('the gemini driver uses the Vertex gateway', function () {
    $gateway = (fn () => $this->gateway)->call(Ai::textProvider(config('ai.default')));

    expect($gateway)->toBeInstanceOf(VertexGeminiGateway::class);
});
