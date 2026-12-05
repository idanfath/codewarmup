<?php

use App\Services\Materials\LlamaParseParser;
use App\Services\Materials\MaterialParseFailed;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

function llamaParser(string $tier = 'cost_effective'): LlamaParseParser
{
    return new LlamaParseParser(key: 'k', url: 'https://llama.test', tier: $tier, pollSeconds: 2, timeoutSeconds: 60);
}

function materialFile(): string
{
    $path = tempnam(sys_get_temp_dir(), 'mat');
    file_put_contents($path, '%PDF-1.4 fake');

    return $path;
}

beforeEach(fn () => Sleep::fake());

test('uploads, starts a job and returns the pages in order once it completes', function () {
    Http::fake([
        'llama.test/api/v1/beta/files' => Http::response(['id' => 'file-1']),
        'llama.test/api/v2/parse' => Http::response(['id' => 'job-1']),
        'llama.test/api/v2/parse/job-1*' => Http::sequence()
            ->push(['job' => ['status' => 'PENDING']])
            ->push(['job' => ['status' => 'COMPLETED'], 'markdown' => ['pages' => [
                ['page_number' => 2, 'markdown' => "Gambar 4.1\n"],
                ['page_number' => 1, 'markdown' => '# Modul 4'],
            ]]]),
    ]);

    $pages = llamaParser()->parse(materialFile(), 'application/pdf', 'modul.pdf');

    expect($pages)->toBe([
        ['page' => 1, 'markdown' => '# Modul 4'],
        ['page' => 2, 'markdown' => 'Gambar 4.1'],
    ]);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://llama.test/api/v2/parse'
        && $request['file_id'] === 'file-1'
        && $request['tier'] === 'cost_effective'
        && $request['disable_cache'] === true
        && filled($request['agentic_options']['custom_prompt']));
    Sleep::assertSleptTimes(1);
});

test('the fast tier gets no custom prompt', function () {
    Http::fake([
        'llama.test/api/v1/beta/files' => Http::response(['id' => 'file-1']),
        'llama.test/api/v2/parse' => Http::response(['id' => 'job-1']),
        'llama.test/api/v2/parse/job-1*' => Http::response(['job' => ['status' => 'COMPLETED'], 'markdown' => ['pages' => [['page_number' => 1, 'markdown' => 'x']]]]),
    ]);

    llamaParser('fast')->parse(materialFile(), 'image/jpeg', 'foto.jpg');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://llama.test/api/v2/parse'
        && ! isset($request['agentic_options']));
});

test('a failed job or an http error becomes MaterialParseFailed', function (array $fakes) {
    Http::fake($fakes);

    llamaParser()->parse(materialFile(), 'application/pdf', 'modul.pdf');
})->with([
    'job failed' => fn () => [
        'llama.test/api/v1/beta/files' => Http::response(['id' => 'file-1']),
        'llama.test/api/v2/parse' => Http::response(['id' => 'job-1']),
        'llama.test/api/v2/parse/job-1*' => Http::response(['job' => ['status' => 'FAILED', 'error_message' => 'bad pdf']]),
    ],
    'upload rejected' => fn () => [
        'llama.test/*' => Http::response(['detail' => 'Unauthorized'], 401),
    ],
])->throws(MaterialParseFailed::class);

test('gives up when the job does not finish in time', function () {
    Http::fake([
        'llama.test/api/v1/beta/files' => Http::response(['id' => 'file-1']),
        'llama.test/api/v2/parse' => Http::response(['id' => 'job-1']),
        'llama.test/api/v2/parse/job-1*' => function () {
            $this->travel(31)->seconds();

            return Http::response(['job' => ['status' => 'RUNNING']]);
        },
    ]);

    llamaParser()->parse(materialFile(), 'application/pdf', 'modul.pdf');
})->throws(MaterialParseFailed::class, 'did not finish');
