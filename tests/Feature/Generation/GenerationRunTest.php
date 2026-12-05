<?php

use App\Ai\Agents\ProblemGenerator;
use App\Ai\Middleware\GenerationSteps;
use App\Enums\AttemptStatus;
use App\Enums\GenerationStatus;
use App\Enums\ProgrammingLanguage;
use App\Jobs\RunGeneration;
use App\Models\GenerationJob;
use App\Models\Material;
use App\Models\Notification;
use App\Models\Problem;
use App\Models\User;
use App\Services\Ai\Embedder;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;
use App\Services\Generation\GenerationPresenter;
use App\Services\Generation\GenerationRun;
use App\Services\Generation\GenerationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Streaming\Events\ProviderToolEvent;
use Laravel\Ai\Streaming\Events\ReasoningDelta;
use Laravel\Ai\Streaming\Events\ReasoningEnd;
use Laravel\Ai\Streaming\Events\ToolInputStart;
use Laravel\Ai\ToolChoice;
use Laravel\Ai\Tools\ToolNameResolver;
use Tests\Fakes\ScriptedCodeRunner;

uses(LazilyRefreshDatabase::class);

/**
 * submit_problem arguments: tests are numbers, the answer is their sum.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function submission(array $overrides = []): array
{
    $tests = array_map(fn (int $i): array => ['input' => "{$i} {$i}", 'small' => $i <= 6], range(1, 8));

    return $overrides + [
        'title' => 'Jumlah Semua',
        'difficulty' => 'easy',
        'topics' => ['Array'],
        'idea_summary' => 'Jumlahkan semua bilangan.',
        'statement_md' => 'Hitung jumlah semua bilangan.',
        'hints' => ['Satu', 'Dua', 'Tiga'],
        'editorial_md' => 'Jumlahkan.',
        'reference_solution' => 'REF',
        'brute_force_solution' => 'BRUTE',
        'tests' => $tests,
    ];
}

function toolCall(string $name, array $arguments = []): ToolCall
{
    static $id = 0;

    return new ToolCall('call-'.++$id, $name, $arguments);
}

function runGeneration(GenerationJob $job): GenerationJob
{
    (new RunGeneration($job))->handle(app(GenerationService::class));

    return $job->fresh();
}

beforeEach(function () {
    $this->runner = new ScriptedCodeRunner(fn (string $code, string $stdin): RunResult|string => match ($code) {
        'WRONG' => "0\n",
        'STARTER' => '',
        'CRASH' => new RunResult(RunStatus::RuntimeError, '', 'IndexError', 1, 10, 3000),
        default => array_sum(array_map('intval', preg_split('/\s+/', trim($stdin)))).PHP_EOL,
    });
    $this->app->instance(CodeRunner::class, $this->runner);

    $this->app->instance(Embedder::class, new class extends Embedder
    {
        public function embed(array $texts, ?User $user = null): array
        {
            return [[1.0, 0.0]];
        }
    });
});

test('a run that passes validation publishes the problem and opens attempt 1', function () {
    $job = GenerationJob::factory()->create(['description' => 'Soal penjumlahan array']);
    Problem::factory()->for($job->user)->create(['title' => 'Soal Lama', 'idea_summary' => 'Cari maksimum.', 'topics' => ['Array']]);
    ProblemGenerator::fake([
        toolCall('run_code', ['code' => 'print(1)']),
        toolCall('submit_problem', submission()),
    ])->preventStrayPrompts();

    $job = runGeneration($job);

    expect($job->status)->toBe(GenerationStatus::Succeeded)
        ->and($job->submissions)->toBe(1)
        ->and($job->conversation_id)->not->toBeNull()
        ->and(array_column($job->progress, 'step'))->toBe(['checking_previous', 'testing_code', 'validating', 'publishing']);

    $problem = $job->problem;
    expect($problem->title)->toBe('Jumlah Semua')
        ->and($problem->time_limit_ms)->toBe(1000)
        ->and($problem->embedding)->toEqual([1, 0])
        ->and($problem->testCases()->orderBy('position')->first())->toMatchArray([
            'position' => 1, 'input' => "1 1\n", 'expected_output' => "2\n", 'is_sample' => true, 'is_small' => true,
        ])
        ->and($problem->testCases()->count())->toBe(8)
        ->and($problem->attempts()->sole())->number->toBe(1)->status->toBe(AttemptStatus::Running)
        ->and(Notification::query()->sole())
        ->title->toBe('Soalmu sudah siap')
        ->body->toBe('Jumlah Semua')
        ->action_url->toBe(route('app.generations.show', $job, false));

    ProblemGenerator::assertPrompted(fn ($prompt) => $prompt->contains('Soal penjumlahan array')
        && $prompt->contains('Soal Lama [easy; Array]: Cari maksimum.'));
});

test('the problem is written, checked and opened in the language the user chose', function () {
    $job = GenerationJob::factory()->create(['language' => ProgrammingLanguage::Cpp]);
    $job->user->update(['default_language' => ProgrammingLanguage::Java]);
    ProblemGenerator::fake([toolCall('submit_problem', submission(['language' => 'cpp']))])->preventStrayPrompts();

    $problem = runGeneration($job)->problem;

    expect($problem->language)->toBe(ProgrammingLanguage::Cpp)
        ->and($problem->attempts()->sole()->language)->toBe(ProgrammingLanguage::Cpp)
        ->and(collect($this->runner->calls)->whereIn('code', ['REF', 'BRUTE'])->pluck('language')->unique()->all())->toBe([ProgrammingLanguage::Cpp])
        ->and(app(GenerationPresenter::class)->show($job->fresh()))
        ->language->toBe('cpp')
        ->problem->language->toBe('cpp');

    ProblemGenerator::assertPrompted(fn ($prompt) => $prompt->contains('The user chose C++ (language: cpp).'));
});

test('another language than the chosen one is refused until the user was asked', function () {
    $job = GenerationJob::factory()->create();
    ProblemGenerator::fake([
        toolCall('submit_problem', submission(['language' => 'cpp'])),
        toolCall('submit_problem', submission(['language' => 'python'])),
    ])->preventStrayPrompts();

    $job = runGeneration($job);

    expect($job->submissions)->toBe(1)
        ->and($job->problem->language)->toBe(ProgrammingLanguage::Python);
});

test('after asking, the agent may switch to the language the user answered', function () {
    $job = GenerationJob::factory()->create([
        'question_rounds' => [['questions' => [['question' => 'Python atau C++?', 'options' => []]], 'answers' => ['C++']]],
    ]);
    ProblemGenerator::fake([toolCall('submit_problem', submission(['language' => 'cpp']))])->preventStrayPrompts();

    $job = runGeneration($job);

    expect($job->problem->language)->toBe(ProgrammingLanguage::Cpp)
        ->and(collect($job->activity)->firstWhere('kind', 'language')['text'])->toBe('Bahasa soal diganti ke C++ sesuai jawabanmu');
});

test('a starter that only reads the input is kept for the editor', function () {
    ProblemGenerator::fake([toolCall('submit_problem', submission(['starter_code' => 'STARTER']))])->preventStrayPrompts();

    $problem = runGeneration(GenerationJob::factory()->create())->problem;

    expect($problem->starter_code)->toBe('STARTER')
        ->and(collect($this->runner->calls)->where('code', 'STARTER')->count())->toBe(6);
});

test('a starter that crashes or already solves the tests is dropped for the fixed template', function (string $starter) {
    ProblemGenerator::fake([toolCall('submit_problem', submission(['starter_code' => $starter]))])->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create());

    expect($job->status)->toBe(GenerationStatus::Succeeded)
        ->and($job->problem->starter_code)->toBeNull()
        ->and(collect($job->activity)->pluck('text'))->toContain('Starter code dari AI tidak lolos cek, editor memakai template bawaan');
})->with(['crashes' => 'CRASH', 'solves' => 'REF']);

test('the activity feed lists what the agent did, each action replaced by its outcome', function () {
    $job = GenerationJob::factory()->create();
    ProblemGenerator::fake([
        toolCall('run_code', ['code' => 'print(1)']),
        toolCall('submit_problem', submission(['reference_solution' => 'WRONG'])),
        toolCall('submit_problem', submission()),
    ])->preventStrayPrompts();

    $activity = runGeneration($job)->activity;

    expect(array_map(fn (array $entry): array => [$entry['kind'], $entry['text'], $entry['tone'] ?? null], $activity))->toBe([
        ['run', 'Kode Python selesai (100 ms)', 'ok'],
        ['validate', 'Percobaan 1 belum lolos: 6 hal perlu diperbaiki', 'fail'],
        ['validate', 'Percobaan 2 lolos validasi', 'ok'],
    ]);
});

test('only the title of each streamed thought is kept, and writing the problem gets a line', function () {
    $run = new GenerationRun(GenerationJob::factory()->create());

    foreach ([
        new ReasoningDelta('e1', 'r1', '**Memilih ide**', time()),
        new ReasoningDelta('e2', 'r1', ' Saya pilih prefix sum karena N besar.', time()),
        new ReasoningDelta('e3', 'r1', '**Cek batasan** N sampai 10^5.', time()),
        new ReasoningEnd('e4', 'r1', time()),
        new ToolInputStart('e5', 't1', 'submit_problem', time()),
        new ReasoningDelta('e6', 'r2', 'Tanpa judul.', time()),
        new ToolInputStart('e7', 't2', 'run_code', time()),
    ] as $event) {
        $run->record($event);
    }
    $run->flushActivity();

    $activity = $run->job->fresh()->activity;

    expect(array_map(fn (array $entry): array => [$entry['kind'], $entry['text']], $activity))->toBe([
        ['thought', 'Memilih ide'],
        ['thought', 'Cek batasan'],
        ['write', 'Menulis soal: pernyataan, solusi, test, dan hint'],
        ['thought', ''],
    ])->and(json_encode($activity))->not->toContain('prefix sum');
});

test('the agent gets Google search only when the generation allows it', function (bool $allowed) {
    $job = GenerationJob::factory()->create(['web_search' => $allowed]);
    $names = collect((new ProblemGenerator(new GenerationRun($job)))->tools())->map(fn ($tool) => ToolNameResolver::resolve($tool));

    expect($names->contains(fn (string $name): bool => str_contains(strtolower($name), 'search')))->toBe($allowed);
})->with([true, false]);

test('each web search the model runs gets a line, without its queries or results', function () {
    $run = new GenerationRun(GenerationJob::factory()->create());
    $search = fn (string $status, array $data): ProviderToolEvent => new ProviderToolEvent('e', 's1', 'google_search', $data, $status, time(), 'gemini');

    $run->record($search('completed', ['type' => 'google_search_call', 'arguments' => ['queries' => ['segment tree lazy', 'range update']]]));
    $run->record($search('result_received', ['type' => 'google_search_result', 'result' => []]));
    $run->record($search('completed', ['type' => 'google_search_call', 'arguments' => []]));

    $activity = $run->job->fresh()->activity;

    expect(array_map(fn (array $entry): array => [$entry['kind'], $entry['text']], $activity))->toBe([
        ['search', 'Mencari di web'],
        ['search', 'Mencari di web'],
    ])->and(json_encode($activity))->not->toContain('segment tree');
});

test('a failed submission comes back to the agent, which fixes it', function () {
    $prompts = [];
    ProblemGenerator::fake(function () use (&$prompts) {
        return [
            toolCall('submit_problem', submission(['reference_solution' => 'WRONG'])),
            toolCall('submit_problem', submission()),
        ][count($prompts) + ($prompts[] = 0)] ?? null;
    });

    $job = runGeneration(GenerationJob::factory()->create());

    expect($job->status)->toBe(GenerationStatus::Succeeded)
        ->and($job->submissions)->toBe(2)
        ->and($job->validation_log)->toHaveCount(2)
        ->and($job->validation_log[0]['passed'])->toBeFalse()
        ->and($job->validation_log[0]['failures'][0]['step'])->toBe('brute_force');
});

test('a question from the AI notifies the user, with a link back to the generation', function () {
    ProblemGenerator::fake([
        toolCall('ask_user', ['questions' => [['question' => 'Topik apa?'], ['question' => 'Level?']]]),
    ])->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create());

    $notification = Notification::query()->sole();
    expect($notification)
        ->title->toBe('AI punya pertanyaan untukmu')
        ->body->toBe('Topik apa? (+1 pertanyaan lagi)')
        ->action_url->toBe(route('app.generations.show', $job, false))
        ->and($notification->recipients()->pluck('user_id')->all())->toBe([$job->user_id]);
});

test('three failed submissions fail the generation and keep the draft', function () {
    ProblemGenerator::fake(array_fill(0, 3, toolCall('submit_problem', submission(['hints' => ['Satu']]))))
        ->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create());

    expect($job->status)->toBe(GenerationStatus::Failed)
        ->and($job->failure_reason)->toBe(GenerationService::VALIDATION_FAILED)
        ->and($job->submissions)->toBe(3)
        ->and($job->last_draft['hints'])->toBe(['Satu'])
        ->and($job->problem_id)->toBeNull()
        ->and($job->finished_at)->not->toBeNull();
});

test('ask_user pauses the job, and the answers resume the same conversation', function () {
    ProblemGenerator::fake([
        toolCall('ask_user', ['questions' => [['question' => 'Topik apa?', 'options' => [['label' => 'Array', 'description' => 'Satu dimensi.'], ['label' => 'Graf']]]]]),
    ])->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create());

    $questions = [['question' => 'Topik apa?', 'options' => [
        ['label' => 'Array', 'description' => 'Satu dimensi.'],
        ['label' => 'Graf', 'description' => null],
    ]]];
    expect($job->status)->toBe(GenerationStatus::AwaitingAnswer)
        ->and($job->questions)->toBe($questions)
        ->and($job->question_rounds)->toBe([['questions' => $questions, 'answers' => null]])
        ->and(collect($job->activity)->firstWhere('kind', 'ask'))->toMatchArray(['text' => 'Topik apa?', 'round' => 0])
        ->and($job->answer_deadline->diffInMinutes(now()->addMinutes(30)))->toBeLessThan(1);

    $conversation = $job->conversation_id;
    $job->answer(['Graf']);

    ProblemGenerator::fake([toolCall('submit_problem', submission())])->preventStrayPrompts();
    $job = runGeneration($job->fresh());

    expect($job->status)->toBe(GenerationStatus::Succeeded)
        ->and($job->conversation_id)->toBe($conversation)
        ->and($job->question_rounds[0]['answers'])->toBe(['Graf']);

    ProblemGenerator::assertPrompted(fn ($prompt) => $prompt->contains("Q: Topik apa?\nA: Graf"));
});

test('the agent may ask again later in the work, up to the round limit', function () {
    $round = fn (string $answer) => ['questions' => [['question' => 'Topik?', 'options' => []]], 'answers' => [$answer]];
    $job = GenerationJob::factory()->create([
        'conversation_id' => (string) Str::uuid(),
        'questions' => $round('Graf')['questions'],
        'answers' => ['Graf'],
        'question_rounds' => [$round('Array'), $round('Graf')],
    ]);
    ProblemGenerator::fake([
        toolCall('submit_problem', submission(['reference_solution' => 'WRONG'])),
        toolCall('ask_user', ['questions' => [['question' => 'N sampai 10^9 terlalu besar untuk brute force. Boleh diturunkan?']]]),
    ])->preventStrayPrompts();
    $agentTools = fn () => collect((new ProblemGenerator(new GenerationRun($job->fresh())))->tools())
        ->map(fn ($tool) => ToolNameResolver::resolve($tool))->all();

    expect($agentTools())->toContain('ask_user');

    $job = runGeneration($job);

    expect($job->status)->toBe(GenerationStatus::AwaitingAnswer)
        ->and($job->submissions)->toBe(1)
        ->and($job->question_rounds)->toHaveCount(3)
        ->and($job->question_rounds[2]['answers'])->toBeNull()
        ->and(collect($job->activity)->last(fn ($entry) => $entry['kind'] === 'ask')['round'])->toBe(2)
        ->and($agentTools())->not->toContain('ask_user');
});

test('after the user insists on an unsupported request, the agent declines with a reason', function () {
    $job = GenerationJob::factory()->create([
        'questions' => [['question' => 'Boleh satu file saja?', 'options' => []]],
        'answers' => ['Tidak, harus tiga file'],
        'conversation_id' => (string) Str::uuid(),
    ]);
    ProblemGenerator::fake([
        toolCall('decline_request', ['reason' => 'Soal di CodeWarmup harus satu file.']),
    ])->preventStrayPrompts();

    $job = runGeneration($job);

    expect($job->status)->toBe(GenerationStatus::Failed)
        ->and($job->failure_reason)->toBe(GenerationService::DECLINED)
        ->and($job->decline_reason)->toBe('Soal di CodeWarmup harus satu file.')
        ->and($job->problem_id)->toBeNull()
        ->and(app(GenerationPresenter::class)->show($job)['declineReason'])->toBe('Soal di CodeWarmup harus satu file.')
        ->and(Notification::query()->sole())
        ->title->toBe('AI menolak membuat soalmu')
        ->body->toBe('Soal di CodeWarmup harus satu file.')
        ->action_url->toBe(route('app.generations.show', $job, false));
});

test('declining before asking is refused, so even random text gets a question first', function () {
    ProblemGenerator::fake([
        toolCall('decline_request', ['reason' => 'Permintaanmu kosong.']),
        toolCall('ask_user', ['questions' => [['question' => 'Permintaanmu kurang jelas. Mau latihan apa?', 'options' => [['label' => 'Array'], ['label' => 'Terserah AI']]]]]),
    ])->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create(['description' => 'asdasdascascac']));

    expect($job->status)->toBe(GenerationStatus::AwaitingAnswer)
        ->and($job->decline_reason)->toBeNull()
        ->and($job->questions[0]['question'])->toBe('Permintaanmu kurang jelas. Mau latihan apa?');
});

test('an agent that stops without submitting fails the generation', function () {
    ProblemGenerator::fake(['Saya tidak bisa.'])->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create());

    expect($job->status)->toBe(GenerationStatus::Failed)
        ->and($job->failure_reason)->toBe(GenerationService::AGENT_STOPPED);
});

test('the runner going down fails the generation with its own reason', function () {
    $this->app->instance(CodeRunner::class, new ScriptedCodeRunner(fn () => throw new RunnerUnavailable('down')));
    ProblemGenerator::fake([toolCall('submit_problem', submission())])->preventStrayPrompts();

    $job = runGeneration(GenerationJob::factory()->create());

    expect($job->status)->toBe(GenerationStatus::Failed)
        ->and($job->failure_reason)->toBe(GenerationService::RUNNER_UNAVAILABLE)
        ->and($job->submissions)->toBe(0)
        ->and(Notification::query()->sole())
        ->title->toBe('Soalmu gagal dibuat')
        ->body->toBe('Sandbox untuk menguji soal sedang tidak bisa dihubungi.');
});

test('a cancelled generation that fails afterwards sends no notification', function () {
    $job = GenerationJob::factory()->create(['status' => GenerationStatus::Cancelled]);

    app(GenerationService::class)->fail($job, GenerationService::ERROR);

    expect(Notification::query()->count())->toBe(0);
});

test('the run stops at the step limit', function () {
    config(['ai.generation.max_steps' => 3]);
    $calls = 0;
    ProblemGenerator::fake(function () use (&$calls) {
        return ++$calls < 3 ? toolCall('run_code', ['code' => 'print(1)']) : toolCall('submit_problem', submission(['hints' => []]));
    });

    $job = runGeneration(GenerationJob::factory()->create());

    expect($calls)->toBe(3)
        ->and($job->status)->toBe(GenerationStatus::Failed)
        ->and($job->failure_reason)->toBe(GenerationService::AGENT_STOPPED);
});

test('steps must call a tool, and the last tool step may only submit', function () {
    $job = GenerationJob::factory()->create();
    $agent = new ProblemGenerator(new GenerationRun($job));
    $middleware = new GenerationSteps($agent->run, toolSteps: 3);
    $tools = [...$agent->tools()];
    $step = fn (int $number) => new PendingStep(
        number: $number, isFinalStep: $number === 3, provider: 'vertex', model: 'm', instructions: null,
        messages: [], tools: $tools, schema: null, options: null,
    );
    $sent = fn (int $number) => $middleware->handle($step($number), fn (PendingStep $step) => $step);

    expect($sent(1)->options->toolChoice->mode)->toBe(ToolChoice::required)
        ->and(count($sent(1)->tools))->toBe(count($tools))
        ->and($sent(2)->options->toolChoice->toolName)->toBe('submit_problem')
        ->and(array_map(fn ($tool) => $tool->name(), $sent(2)->tools))->toBe(['submit_problem'])
        ->and($sent(3)->stopped())->toBeTrue();
});

test('read_material returns the requested pages and view_material shows images in the next step', function () {
    Storage::fake(Material::DISK);
    Storage::disk(Material::DISK)->put('materials/foto.png', 'png-bytes');
    $job = GenerationJob::factory()->create();
    $pdf = Material::factory()->create();
    $photo = Material::factory()->create(['mime_type' => 'image/png', 'storage_path' => 'materials/foto.png', 'pages' => [['page' => 1, 'markdown' => 'foto']]]);
    $job->materials()->attach($pdf, ['file_name' => 'modul.pdf', 'position' => 1]);
    $job->materials()->attach($photo, ['file_name' => 'papan.png', 'position' => 2]);

    /** @var list<array{prompt: string, attachments: Collection}> $seen */
    $seen = [];
    $responses = [
        toolCall('read_material', ['files' => [['file' => 1, 'pages' => [2]]]]),
        toolCall('view_material', ['files' => [['file' => 2]]]),
        toolCall('run_code', ['code' => 'print(1)']),
        toolCall('submit_problem', submission()),
    ];
    ProblemGenerator::fake(function (string $prompt, Collection $attachments) use (&$seen, $responses) {
        $seen[] = ['prompt' => $prompt, 'attachments' => $attachments];

        return $responses[count($seen) - 1];
    });

    $job = runGeneration($job);

    expect($job->status)->toBe(GenerationStatus::Succeeded)
        ->and($seen[0]['prompt'])->toContain('File 1: modul.pdf (2 pages, parsed)')->toContain('Gambar 4.1')
        // After view_material, the newest user message is the injected image message.
        ->and($seen[2]['prompt'])->toContain('File 2 (papan.png), page 1')
        ->and($seen[2]['attachments'])->toHaveCount(1)
        // It stays in the history at the same place on later steps.
        ->and($seen[3]['attachments'])->toHaveCount(1)
        ->and($job->problem->materials->pluck('pivot.file_name')->all())->toBe(['modul.pdf', 'papan.png']);
});
