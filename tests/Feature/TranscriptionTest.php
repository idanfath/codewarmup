<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['ai.roles.transcribe.key' => 'test-key', 'ai.roles.transcribe.model' => 'whisper-large-v3']);
});

/** Only Groq matters here; Inertia SSR may also hit a running Vite server. */
function assertGroqNotCalled(): void
{
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'api.groq.com'));
}

function recording(string $mime = 'audio/webm', int $kilobytes = 20): UploadedFile
{
    return UploadedFile::fake()->create('recording.webm', $kilobytes, $mime);
}

test('a recording is transcribed into text', function () {
    Http::fake(['api.groq.com/*' => Http::response(['text' => ' Buat soal binary search. '])]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('app.transcriptions.store'), ['audio' => recording()])
        ->assertOk()
        ->assertExactJson(['text' => 'Buat soal binary search.']);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.groq.com/openai/v1/audio/transcriptions'
        && $request->hasHeader('Authorization', 'Bearer test-key')
        && collect($request->data())->contains(fn ($part) => $part['name'] === 'model' && $part['contents'] === 'whisper-large-v3')
        && collect($request->data())->contains(fn ($part) => $part['name'] === 'language' && $part['contents'] === 'id')
        && collect($request->data())->contains(fn ($part) => $part['name'] === 'file' && $part['filename'] === 'recording.webm'));
});

test('a groq failure returns a friendly 503 and no text', function () {
    Http::fake(['api.groq.com/*' => Http::response(['error' => ['message' => 'boom']], 500)]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('app.transcriptions.store'), ['audio' => recording()])
        ->assertStatus(503)
        ->assertJsonMissingPath('text')
        ->assertJsonPath('message', 'Input suara sedang bermasalah. Coba lagi, atau ketik saja.');
});

test('non-audio files and oversized recordings are rejected', function (UploadedFile $file) {
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->postJson(route('app.transcriptions.store'), ['audio' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    assertGroqNotCalled();
})->with([
    'pdf' => fn () => UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf'),
    'too big' => fn () => recording(kilobytes: 10241),
]);

test('without a groq key the mic is hidden and the endpoint is unavailable', function () {
    config(['ai.roles.transcribe.key' => null]);
    Http::fake();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('voiceInput', false));

    $this->actingAs($user)
        ->postJson(route('app.transcriptions.store'), ['audio' => recording()])
        ->assertStatus(503);

    assertGroqNotCalled();
});

test('the mic is shown when a groq key is set', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('voiceInput', true));
});

test('guests cannot transcribe', function () {
    Http::fake();

    $this->postJson(route('app.transcriptions.store'), ['audio' => recording()])
        ->assertUnauthorized();

    assertGroqNotCalled();
});
