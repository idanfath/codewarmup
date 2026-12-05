<?php

use App\Enums\GenerationStatus;
use App\Enums\MaterialParseStatus;
use App\Enums\ProgrammingLanguage;
use App\Jobs\RunGeneration;
use App\Models\Attempt;
use App\Models\GenerationJob;
use App\Models\Material;
use App\Models\Notification;
use App\Models\Problem;
use App\Models\User;
use App\Services\Materials\MaterialParseFailed;
use App\Services\Materials\MaterialParser;
use App\Services\Materials\MaterialStore;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    Storage::fake(Material::DISK);
    Process::fake(['*pdfinfo*' => Process::result("Pages:           1\n")]);
    $this->user = User::factory()->create();
});

function pdfUpload(string $name, string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n{$content}");
}

test('generating stores each file once, attaches them in order and queues the run', function () {
    $known = pdfUpload('lama.pdf', 'shared');
    $existing = Material::factory()->create(['file_hash' => hash_file('sha256', $known->getRealPath())]);

    $response = $this->actingAs($this->user)->post(route('app.generations.store'), [
        'description' => '  Soal linked list  ',
        'materials' => [pdfUpload('modul.pdf', 'new'), pdfUpload('modul-lagi.pdf', 'shared'), pdfUpload('kembar.pdf', 'new')],
    ]);

    $generation = GenerationJob::sole();
    $response->assertRedirect(route('app.generations.show', $generation));

    expect($generation->description)->toBe('Soal linked list')
        ->and($generation->web_search)->toBeTrue()
        ->and($generation->status)->toBe(GenerationStatus::Queued)
        ->and($generation->materials->pluck('pivot.file_name')->all())->toBe(['modul.pdf', 'modul-lagi.pdf'])
        ->and($generation->materials[1]->id)->toBe($existing->id)
        ->and(Material::count())->toBe(2);

    Storage::disk(Material::DISK)->assertExists($generation->materials[0]->storage_path);
    Queue::assertPushed(RunGeneration::class, fn (RunGeneration $job) => $job->generation->is($generation));
});

test('a generation needs a description or a material of an accepted type', function (array $payload, string $field) {
    $this->actingAs($this->user)->post(route('app.generations.store'), $payload)->assertSessionHasErrors($field);

    expect(GenerationJob::count())->toBe(0);
})->with([
    'nothing' => [[], 'description'],
    'a text file' => [['materials' => [UploadedFile::fake()->create('catatan.txt', 1, 'text/plain')]], 'materials.0'],
    'six files' => [['description' => 'x', 'materials' => array_map(fn (int $i) => pdfUpload("{$i}.pdf", (string) $i), range(1, 6))], 'materials'],
]);

test('photos may be 5 MB and PDFs 10 MB each', function (UploadedFile $file, bool $accepted) {
    $response = $this->actingAs($this->user)->post(route('app.generations.store'), ['materials' => [$file]]);

    $accepted
        ? $response->assertSessionHasNoErrors()
        : $response->assertSessionHasErrors(['materials.0' => 'File terlalu besar. PDF maksimal 10 MB, foto maksimal 5 MB.']);
})->with([
    '6 MB photo' => fn () => [UploadedFile::fake()->create('papan.jpg', 6 * 1024, 'image/jpeg'), false],
    '4 MB photo' => fn () => [UploadedFile::fake()->create('papan.jpg', 4 * 1024, 'image/jpeg'), true],
    '9 MB pdf' => fn () => [UploadedFile::fake()->create('modul.pdf', 9 * 1024, 'application/pdf'), true],
    '11 MB pdf' => fn () => [UploadedFile::fake()->create('modul.pdf', 11 * 1024, 'application/pdf'), false],
]);

test('all PDFs together may have at most 80 pages', function () {
    Process::fake(['*pdfinfo*' => Process::result("Pages:           30\n")]);

    $this->actingAs($this->user)->post(route('app.generations.store'), [
        'materials' => [pdfUpload('a.pdf', 'a'), pdfUpload('b.pdf', 'b'), pdfUpload('c.pdf', 'c')],
    ])->assertSessionHasErrors(['materials' => 'Total halaman PDF maksimal 80 (sekarang 90). Unggah bab yang relevan saja.']);

    expect(GenerationJob::count())->toBe(0);
});

test('a PDF that cannot be opened is rejected', function () {
    Process::fake(['*pdfinfo*' => Process::result(errorOutput: 'Syntax Error', exitCode: 1)]);

    $this->actingAs($this->user)->post(route('app.generations.store'), ['materials' => [pdfUpload('rusak.pdf', 'x')]])
        ->assertSessionHasErrors(['materials.0' => 'PDF rusak.pdf tidak bisa dibuka. Coba ekspor ulang file-nya.']);
});

test('a photo alone is enough to generate', function () {
    $this->actingAs($this->user)->post(route('app.generations.store'), [
        'materials' => [UploadedFile::fake()->createWithContent('papan.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='))],
    ])->assertRedirect();

    expect(GenerationJob::sole()->materials->sole()->mime_type)->toBe('image/png');
});

test('a running attempt or an active generation blocks a new generation', function () {
    $attempt = Attempt::factory()->for($this->user)->create();

    $this->actingAs($this->user)->post(route('app.generations.store'), ['description' => 'x'])
        ->assertRedirect(route('app.attempts.show', $attempt))
        ->assertSessionHas('error');

    $attempt->delete();
    $active = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Running)->create();

    $this->actingAs($this->user)->post(route('app.generations.store'), ['description' => 'x'])
        ->assertRedirect(route('app.generations.show', $active));

    expect(GenerationJob::count())->toBe(1);
    Queue::assertNothingPushed();
});

test('an active generation blocks starting an attempt, until its questions expire', function () {
    $problem = Problem::factory()->for($this->user)->create();
    $generation = GenerationJob::factory()->for($this->user)->awaitingAnswer()->create();

    $this->actingAs($this->user)->post(route('app.attempts.store', $problem))
        ->assertRedirect(route('app.generations.show', $generation))
        ->assertSessionHas('error');

    $generation->update(['answer_deadline' => now()->subMinute()]);

    $this->actingAs($this->user)->post(route('app.attempts.store', $problem))
        ->assertRedirect(route('app.attempts.show', Attempt::sole()));

    expect($generation->fresh()->status)->toBe(GenerationStatus::Expired);
});

test('the progress page shows the generation to its owner only', function () {
    $generation = GenerationJob::factory()->for($this->user)->awaitingAnswer()->create(['progress' => [['step' => 'drafting', 'at' => now()->toIso8601String()]]]);
    $generation->materials()->attach(Material::factory()->create(), ['file_name' => 'modul.pdf', 'position' => 1]);

    $this->actingAs($this->user)->get(route('app.generations.show', $generation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('app/generations/show')
            ->where('generation.status', 'awaiting_answer')
            ->where('generation.questions.0.question', 'Bahasa apa yang dipakai di kelasmu?')
            ->where('generation.materials.0', ['name' => 'modul.pdf', 'kind' => 'pdf'])
            ->where('generation.pageCount', 2)
            ->where('generation.progress', ['drafting'])
            ->missing('generation.last_draft')
            ->missing('generation.conversation_id'));

    $this->actingAs(User::factory()->create())->get(route('app.generations.show', $generation))->assertNotFound();
});

test('a finished generation shows the problem and links its attempt', function () {
    $problem = Problem::factory()->for($this->user)->withTests()->create(['title' => 'Hapus Node']);
    $attempt = Attempt::factory()->for($this->user)->for($problem)->create();
    $generation = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Succeeded)->create([
        'problem_id' => $problem->id,
        'last_draft' => ['title' => 'Hapus Node', 'difficulty' => 'easy', 'reference_solution' => 'secret'],
    ]);

    $this->actingAs($this->user)->get(route('app.generations.show', $generation))
        ->assertInertia(fn (Assert $page) => $page
            ->where('generation.problem.title', 'Hapus Node')
            ->where('generation.problem.attemptUrl', route('app.attempts.show', $attempt))
            ->where('generation.draft', ['title' => 'Hapus Node', 'difficulty' => 'easy']));
});

test('answering the questions queues the follow-up run', function () {
    $generation = GenerationJob::factory()->for($this->user)->awaitingAnswer()->create();

    $this->actingAs($this->user)->post(route('app.generations.answer', $generation), ['answers' => [' Python ']])
        ->assertRedirect(route('app.generations.show', $generation));

    expect($generation->fresh())->status->toBe(GenerationStatus::Queued)->answers->toBe(['Python'])
        ->and($generation->fresh()->question_rounds[0]['answers'])->toBe(['Python']);
    Queue::assertPushed(RunGeneration::class);
});

test('answers must match the questions and arrive before the deadline', function () {
    $generation = GenerationJob::factory()->for($this->user)->awaitingAnswer()->create();

    $this->actingAs($this->user)->post(route('app.generations.answer', $generation), ['answers' => ['a', 'b']])
        ->assertSessionHasErrors('answers');

    $generation->update(['answer_deadline' => now()->subSecond()]);

    $this->actingAs($this->user)->post(route('app.generations.answer', $generation), ['answers' => ['Python']])
        ->assertSessionHas('error');

    expect($generation->fresh()->status)->toBe(GenerationStatus::Expired);
    Queue::assertNothingPushed();
});

test('cancelling ends an active generation', function () {
    $generation = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Running)->create();

    $this->actingAs($this->user)->post(route('app.generations.cancel', $generation))
        ->assertRedirect(route('app.dashboard'));

    expect($generation->fresh())->status->toBe(GenerationStatus::Cancelled)->finished_at->not->toBeNull();
});

test('web search can be turned off for a generation', function () {
    $this->actingAs($this->user)->post(route('app.generations.store'), ['description' => 'Soal stack', 'web_search' => '0']);

    expect(GenerationJob::sole()->web_search)->toBeFalse();
});

test('a generation is for the chosen language, or the user\'s default from settings', function () {
    $this->user->update(['default_language' => ProgrammingLanguage::Java]);

    $this->actingAs($this->user)->post(route('app.generations.store'), ['description' => 'Soal stack']);
    GenerationJob::sole()->update(['status' => GenerationStatus::Cancelled]);
    $this->actingAs($this->user)->post(route('app.generations.store'), ['description' => 'Soal stack', 'language' => 'cpp']);

    expect(GenerationJob::orderBy('id')->pluck('language')->all())->toBe([ProgrammingLanguage::Java, ProgrammingLanguage::Cpp]);

    $this->actingAs($this->user)->post(route('app.generations.store'), ['description' => 'Soal stack', 'language' => 'cobol'])
        ->assertSessionHasErrors('language');
});

test('trying again starts a new generation with the same description, materials, language and web search choice', function () {
    $failed = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Failed)->create(['description' => 'Soal graf', 'web_search' => false, 'language' => ProgrammingLanguage::Go]);
    $failed->materials()->attach(Material::factory()->create(), ['file_name' => 'graf.pdf', 'position' => 1]);

    $this->actingAs($this->user)->post(route('app.generations.retry', $failed))->assertRedirect();

    $retry = GenerationJob::latest('id')->first();
    expect($retry->isNot($failed))->toBeTrue()
        ->and($retry->description)->toBe('Soal graf')
        ->and($retry->materials->sole()->pivot->file_name)->toBe('graf.pdf')
        ->and($retry->web_search)->toBeFalse()
        ->and($retry->language)->toBe(ProgrammingLanguage::Go);
    Queue::assertPushed(RunGeneration::class);
});

test('the scheduler expires unanswered questions', function () {
    $late = GenerationJob::factory()->awaitingAnswer()->create(['answer_deadline' => now()->subMinute()]);
    $waiting = GenerationJob::factory()->awaitingAnswer()->create();

    $this->artisan('generations:expire')->assertSuccessful();

    expect($late->fresh()->status)->toBe(GenerationStatus::Expired)
        ->and($waiting->fresh()->status)->toBe(GenerationStatus::AwaitingAnswer)
        ->and(Notification::query()->sole())
        ->title->toBe('Pertanyaan AI kedaluwarsa')
        ->action_url->toBe(route('app.generations.show', $late, false))
        ->and(Notification::query()->sole()->recipients()->pluck('user_id')->all())->toBe([$late->user_id]);
});

test('materials are parsed once before the agent runs; a failed file becomes a warning', function () {
    // Parse step only: the agent itself is covered in GenerationRunTest.
    $parser = new class implements MaterialParser
    {
        public array $parsed = [];

        public function parse(string $path, string $mimeType, string $fileName): array
        {
            $this->parsed[] = $fileName;

            if ($fileName === 'rusak.pdf') {
                throw new MaterialParseFailed('bad pdf');
            }

            return [['page' => 1, 'markdown' => 'isi']];
        }
    };
    $this->app->instance(MaterialParser::class, $parser);

    $generation = GenerationJob::factory()->for($this->user)->create();
    $generation->materials()->attach(Material::factory()->create(['parse_status' => MaterialParseStatus::Pending, 'pages' => null]), ['file_name' => 'baru.pdf', 'position' => 1]);
    $generation->materials()->attach(Material::factory()->create(['parse_status' => MaterialParseStatus::Pending, 'pages' => null]), ['file_name' => 'rusak.pdf', 'position' => 2]);
    $generation->materials()->attach(Material::factory()->create(), ['file_name' => 'lama.pdf', 'position' => 3]);

    app(MaterialStore::class)->parse($generation);

    expect($parser->parsed)->toBe(['baru.pdf', 'rusak.pdf'])
        ->and($generation->materials[0]->fresh()->parse_status)->toBe(MaterialParseStatus::Parsed)
        ->and($generation->materials[1]->fresh())->parse_status->toBe(MaterialParseStatus::Failed)->parse_error->toBe('bad pdf')
        ->and($generation->fresh()->warnings)->toBe([['type' => 'parse_failed', 'file' => 'rusak.pdf']]);
});

test('a generation in progress is listed in Soal Saya and on the dashboard until it is done', function () {
    $generation = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Running)->create(['description' => 'Soal tree traversal']);
    $expected = ['url' => route('app.generations.show', $generation), 'status' => 'running', 'title' => 'Soal tree traversal'];

    $this->actingAs($this->user)->get(route('app.problems.index'))
        ->assertInertia(fn (Assert $page) => $page->where('activeGeneration', $expected));
    $this->actingAs($this->user)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.activeGeneration', $expected));

    // Once the agent has a draft, its title replaces the description.
    $generation->update(['last_draft' => ['title' => 'Kedalaman Pohon']]);
    $this->actingAs($this->user)->get(route('app.problems.index'))
        ->assertInertia(fn (Assert $page) => $page->where('activeGeneration.title', 'Kedalaman Pohon'));

    $generation->update(['status' => GenerationStatus::Succeeded]);
    $this->actingAs($this->user)->get(route('app.problems.index'))
        ->assertInertia(fn (Assert $page) => $page->where('activeGeneration', null));
});

test('a user may start a limited number of generations a day; runs that failed on our side or were declined are given back', function () {
    config(['ai.generation.daily_limit' => 3]);
    $finished = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Succeeded);
    $finished->count(3)->create();
    $finished->create(['created_at' => now()->subDays(2)]);
    GenerationJob::factory()->for($this->user)->status(GenerationStatus::Failed)->create(['failure_reason' => 'runner_unavailable']);
    GenerationJob::factory()->for($this->user)->status(GenerationStatus::Failed)->create(['failure_reason' => 'declined']);

    $this->actingAs($this->user)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.generationQuota', ['left' => 0, 'limit' => 3]));

    $this->actingAs($this->user)->from(route('app.dashboard'))
        ->post(route('app.generations.store'), ['description' => 'Soal stack'])
        ->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('error');

    expect(GenerationJob::count())->toBe(6);
    Queue::assertNothingPushed();
});

test('admin accounts cannot generate; they use a user account for that', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.generationQuota', null));

    $this->actingAs($admin)->from(route('app.dashboard'))
        ->post(route('app.generations.store'), ['description' => 'Soal stack'])
        ->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('error');

    expect(GenerationJob::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('buat ulang can change the description, language and web search; the materials stay', function () {
    $declined = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Failed)
        ->create(['description' => 'Soal GUI kalkulator', 'failure_reason' => 'declined', 'web_search' => true]);
    $declined->materials()->attach(Material::factory()->create(), ['file_name' => 'modul.pdf', 'position' => 1]);

    $this->actingAs($this->user)
        ->post(route('app.generations.retry', $declined), ['description' => '  Soal kalkulator lewat stdin  ', 'web_search' => '0', 'language' => 'c'])
        ->assertRedirect();

    $retry = GenerationJob::latest('id')->first();
    expect($retry->isNot($declined))->toBeTrue()
        ->and($retry->description)->toBe('Soal kalkulator lewat stdin')
        ->and($retry->web_search)->toBeFalse()
        ->and($retry->language)->toBe(ProgrammingLanguage::C)
        ->and($retry->materials->sole()->pivot->file_name)->toBe('modul.pdf');
});

test('buat ulang needs a description when there are no materials', function () {
    $failed = GenerationJob::factory()->for($this->user)->status(GenerationStatus::Failed)->create(['description' => 'Soal graf']);

    $this->actingAs($this->user)
        ->post(route('app.generations.retry', $failed), ['description' => '   '])
        ->assertSessionHasErrors(['description' => 'Tulis dulu soal seperti apa yang kamu mau.']);

    expect(GenerationJob::count())->toBe(1);
});
