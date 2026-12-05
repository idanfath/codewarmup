<?php

use App\Ai\Agents\ReviewChat;
use App\Enums\AiFeature;
use App\Listeners\RecordAgentUsage;
use App\Models\AiUsageLog;
use App\Models\Attempt;
use App\Models\User;
use App\Services\Ai\AiUsageRecorder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\ProviderToolCall;
use Laravel\Ai\Responses\Data\TextUsage;

uses(LazilyRefreshDatabase::class);

test('a text call is priced from input, cached input, output and web searches', function () {
    $user = User::factory()->create();

    app(AiUsageRecorder::class)->text(
        AiFeature::Generate,
        'gemini-4-hydrogen',
        new TextUsage(inputTokens: 100_000, outputTokens: 20_000, cacheReadInputTokens: 40_000, reasoningTokens: 5_000),
        $user,
        webSearches: 2,
    );

    // 60k × $1.50 + 40k × $0.075 + 20k × $7.50 per 1M, + 2 × $0.014
    expect(AiUsageLog::sole())
        ->user_id->toBe($user->id)
        ->input_tokens->toBe(100_000)
        ->cached_tokens->toBe(40_000)
        ->output_tokens->toBe(20_000)
        ->thinking_tokens->toBe(5_000)
        ->web_searches->toBe(2)
        ->cost_usd->toBe(0.271);
});

test('a dated price applies from its start day', function () {
    $this->travelTo('2026-12-31 12:00');
    expect(app(AiUsageRecorder::class)->textPrice('gemini-3.8-flash')['input'])->toBe(0.75);

    $this->travelTo('2027-01-01 00:01');
    expect(app(AiUsageRecorder::class)->textPrice('gemini-3.8-flash')['input'])->toBe(1.50)
        ->and(app(AiUsageRecorder::class)->textPrice('unknown-model'))->toBe(['input' => 0.0, 'cached' => 0.0, 'output' => 0.0]);
});

test('transcription is billed for at least 10 seconds and parsing per page', function () {
    $tester = User::factory()->create(['is_tester' => true]);

    app(AiUsageRecorder::class)->transcription('whisper-large-v3', 4.2, $tester);
    app(AiUsageRecorder::class)->materialParse('cost_effective', 10, $tester);

    [$audio, $parse] = AiUsageLog::query()->orderBy('id')->get();

    expect($audio)->audio_seconds->toBe(4.2)->cost_usd->toBe(round(10 / 3600 * 0.111, 6))->tester->toBeTrue()
        ->and($parse)->pages->toBe(10)->cost_usd->toBe(0.045)->model->toBe('llamaparse-cost_effective');
});

test('each agent step is logged for the agent\'s user and subject, with the searches it ran', function () {
    $attempt = Attempt::factory()->gaveUp()->create();
    $response = new StepResponse(
        text: 'Halo',
        toolCalls: [],
        finishReason: FinishReason::Stop,
        usage: new TextUsage(1000, 200),
        meta: new Meta('vertex', 'gemini-3.8-flash'),
        providerToolCalls: [
            new ProviderToolCall('1', 'google_search', ['type' => 'google_search_call', 'arguments' => ['queries' => ['a', 'b']]]),
            new ProviderToolCall('1', 'google_search', ['type' => 'google_search_result']),
        ],
    );

    app(RecordAgentUsage::class)->handle(new StepCompleted('inv', 1, new ReviewChat($attempt), Mockery::mock(TextProvider::class), 'gemini-3.8-flash', true, $response, 120.0));

    expect(AiUsageLog::sole())
        ->feature->toBe(AiFeature::Review)
        ->user_id->toBe($attempt->user_id)
        ->subject_id->toBe($attempt->id)
        ->web_searches->toBe(2);
});
