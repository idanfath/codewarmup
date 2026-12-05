<?php

use App\Ai\Agents\ReviewChat;
use App\Ai\Agents\ReviewSummarizer;
use App\Enums\ReviewMessageRole;
use App\Enums\ReviewMessageStatus;
use App\Models\Attempt;
use App\Models\Material;
use App\Models\Problem;
use App\Models\ReviewMessage;
use App\Models\User;
use App\Services\Review\ReviewChatService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Responses\AgentResponse;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->problem = Problem::factory()->withTests(4)->for($this->user)->create([
        'brute_force_solution' => "print(sum(map(int, input().split())))\n",
    ]);
    $this->attempt = Attempt::factory()->for($this->problem)->gaveUp()->create();

    foreach (["a = input()\nprint(a)\n", "a, b = input().split()\nprint(a + b)\n"] as $index => $code) {
        $this->attempt->snapshots()->create([
            'number' => $index + 1,
            'language' => 'python',
            'code' => $code,
            'code_hash' => md5($code),
            'passed_tests' => 0,
            'total_tests' => 4,
            'test_results' => array_fill(0, 4, ['verdict' => 'wrong', 'time_ms' => 5]),
            'first_failure' => ['position' => 1, 'verdict' => 'wrong', 'input' => "1 10\n", 'expected' => "11\n", 'actual' => "110\n", 'stderr' => ''],
        ]);
    }
});

function reviewPage()
{
    return test()->actingAs(test()->user)->get(route('app.attempts.show', test()->attempt));
}

test('opening the review page writes the opening review once, with cards checked and follow-ups split off', function () {
    ReviewChat::fake([implode("\n", [
        'Kamu menggabungkan string, bukan angka.',
        '[[snap:2#L1-2]]',
        '[[snap:9#L1]]',
        '[[diff:1..2]]',
        '[[fix:2#L1]]',
        '```python',
        'a, b = map(int, input().split())',
        '```',
        '[[ask:Kenapa hasilnya 110?]]',
        '[[ask:Apa bedanya int dan str?]]',
    ])]);

    reviewPage()->assertOk();
    reviewPage();

    $messages = $this->attempt->reviewMessages()->get();
    expect($messages)->toHaveCount(1)
        ->and($messages[0]->role)->toBe(ReviewMessageRole::Assistant)
        ->and($messages[0]->status)->toBe(ReviewMessageStatus::Done)
        ->and($messages[0]->suggestions)->toBe(['Kenapa hasilnya 110?', 'Apa bedanya int dan str?'])
        ->and($messages[0]->content)
        ->toContain('[[snap:2#L1-2]]', '[[diff:1..2]]', '[[fix:2#L1]]')
        ->not->toContain('[[snap:9#L1]]', '[[ask:');

    ReviewChat::assertPrompted(ReviewChat::OPENING_PROMPT);
});

test('the review page shows the chat and the materials', function () {
    $material = Material::factory()->create();
    $this->problem->materials()->attach($material, ['file_name' => 'Modul4.pdf', 'position' => 1]);

    reviewPage()->assertInertia(fn (Assert $page) => $page
        ->component('app/attempts/review')
        ->has('chat.messages', 1)
        ->where('chat.messages.0.status', 'done')
        ->where('chat.busy', false)
        ->where('materials.0.name', 'Modul4.pdf')
        ->where('materials.0.pageCount', 2)
        ->where('materials.0.url', route('app.attempts.materials.show', [$this->attempt, 1])));
});

test('the agent sees the solutions, every submit and the gave-up tone', function () {
    $instructions = (string) (new ReviewChat($this->attempt))->instructions();

    expect($instructions)
        ->toContain('The user gave up')
        ->toContain('print(a + b)') // reference solution
        ->toContain('print(sum(map(int') // brute force
        ->toContain('Changes from submit 1') // the earlier submit as a diff
        ->toContain('1| a, b = input().split()') // the last submit in full, numbered
        ->toContain('actual:'."\n".'110');
});

test('a question gets an answer that sees the earlier messages', function () {
    ReviewChat::fake(['Pembuka.', 'Karena input() menghasilkan string. [[ask:Lalu bagaimana?]]']);
    reviewPage();

    $this->post(route('app.attempts.review.store', $this->attempt), ['question' => 'Kenapa 110?'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $messages = $this->attempt->reviewMessages()->get();
    expect($messages->pluck('role.value')->all())->toBe(['assistant', 'user', 'assistant'])
        ->and($messages[2]->content)->toBe('Karena input() menghasilkan string.')
        ->and($messages[2]->suggestions)->toBe(['Lalu bagaimana?']);

    $history = iterator_to_array((new ReviewChat($this->attempt, $messages[1]))->messages());
    expect(array_map(fn ($message) => $message->content, $history))->toBe([ReviewChat::OPENING_PROMPT, 'Pembuka.']);
});

test('the reply keeps the model\'s thinking trace', function () {
    ReviewChat::fake([AgentResponse::fakeWithReasoning('**Membaca submit 2** Barisnya salah.', 'Pembuka.')]);
    reviewPage();

    $reply = $this->attempt->reviewMessages()->sole();
    expect($reply->content)->toBe('Pembuka.')
        ->and($reply->thinking)->toBe('**Membaca submit 2** Barisnya salah.');
});

test('a long chat folds its older messages into a summary the agent reads', function () {
    ReviewChat::fake(['Jawaban baru.']);
    ReviewSummarizer::fake(['Student asked about str vs int on submit 2 line 2.']);

    foreach (range(1, ReviewChat::HISTORY) as $index) {
        ReviewMessage::factory()->for($this->attempt)->create([
            'role' => $index % 2 === 1 ? ReviewMessageRole::Assistant : ReviewMessageRole::User,
            'content' => "Pesan {$index}",
        ]);
    }

    $this->actingAs($this->user)->post(route('app.attempts.review.store', $this->attempt), ['question' => 'Lanjut?']);

    ReviewSummarizer::assertPrompted(fn ($prompt) => $prompt->contains('Tutor: Pesan 1') && $prompt->contains('Student: Pesan 12') && ! $prompt->contains('Pesan 13'));

    $attempt = $this->attempt->fresh();
    $question = $attempt->reviewMessages()->where('content', 'Lanjut?')->sole();
    $history = collect((new ReviewChat($attempt, $question))->messages())->pluck('content');

    expect($attempt->review_summary)->toBe('Student asked about str vs int on submit 2 line 2.')
        ->and((string) (new ReviewChat($attempt))->instructions())->toContain('Student asked about str vs int')
        ->and($history->first())->toBe('Continue the review chat.')
        ->and($history->slice(1)->values()->all())->toBe(array_map(fn ($i) => "Pesan {$i}", range(13, 24)));
});

test('a question waits while a reply is still being written', function () {
    ReviewMessage::factory()->for($this->attempt)->streaming()->create();

    $this->actingAs($this->user)
        ->post(route('app.attempts.review.store', $this->attempt), ['question' => 'Halo?'])
        ->assertSessionHasErrors(['question' => 'AI masih menulis jawaban. Tunggu sebentar.']);

    expect($this->attempt->reviewMessages()->count())->toBe(1);
});

test('a question needs text', function () {
    $this->actingAs($this->user)
        ->post(route('app.attempts.review.store', $this->attempt), ['question' => ''])
        ->assertSessionHasErrors(['question' => 'Tulis pertanyaanmu dulu.']);
});

test('questions stop at the limit for one attempt', function () {
    ReviewMessage::factory()->for($this->attempt)->fromUser()->count(ReviewChatService::MAX_QUESTIONS)->create();

    $this->actingAs($this->user)
        ->post(route('app.attempts.review.store', $this->attempt), ['question' => 'Satu lagi?'])
        ->assertSessionHasErrors(['question' => 'Batas pertanyaan untuk attempt ini sudah tercapai.']);
});

test('the chat is closed on a running attempt and on another user\'s attempt', function () {
    $running = Attempt::factory()->for($this->problem)->create(['number' => 2]);

    $this->actingAs($this->user)
        ->post(route('app.attempts.review.store', $running), ['question' => 'Jawabannya apa?'])
        ->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->post(route('app.attempts.review.store', $this->attempt), ['question' => 'Halo?'])
        ->assertNotFound();

    expect(ReviewMessage::count())->toBe(0);
});

test('a failed reply can be written again', function () {
    ReviewChat::fake(fn () => throw new RuntimeException('model down'));
    reviewPage();

    $reply = $this->attempt->reviewMessages()->sole();
    expect($reply->status)->toBe(ReviewMessageStatus::Failed);

    ReviewChat::fake(['Sekarang berhasil.']);
    $this->post(route('app.attempts.review.retry', $this->attempt))->assertSessionHasNoErrors();

    expect($reply->fresh())
        ->status->toBe(ReviewMessageStatus::Done)
        ->content->toBe('Sekarang berhasil.');
});

test('a reply stuck streaming counts as failed and can be retried', function () {
    ReviewChat::fake(['Baru.']);
    $stuck = ReviewMessage::factory()->for($this->attempt)->streaming()->create();
    $stuck->forceFill(['updated_at' => now()->subMinutes(10)])->saveQuietly();

    reviewPage()->assertInertia(fn (Assert $page) => $page->where('chat.messages.0.status', 'failed')->where('chat.busy', false));

    $this->post(route('app.attempts.review.retry', $this->attempt));

    expect($stuck->fresh()->content)->toBe('Baru.');
});

test('a material file opens for the attempt owner only', function () {
    Storage::fake('local');
    $material = Material::factory()->create();
    Storage::disk('local')->put($material->storage_path, '%PDF-1.4 test');
    $this->problem->materials()->attach($material, ['file_name' => 'Modul4.pdf', 'position' => 1]);

    $this->actingAs($this->user)
        ->get(route('app.attempts.materials.show', [$this->attempt, 1]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->get(route('app.attempts.materials.show', [$this->attempt, 2]))->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('app.attempts.materials.show', [$this->attempt, 1]))
        ->assertNotFound();
});
