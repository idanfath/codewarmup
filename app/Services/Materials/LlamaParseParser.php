<?php

namespace App\Services\Materials;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * LlamaParse v2: upload the file, start a parse job, poll until it is done.
 * The result already comes per page (`markdown.pages[]`), so page numbers
 * survive for read_material and the review's material cards.
 */
class LlamaParseParser implements MaterialParser
{
    /** Steers the agentic tiers; `fast` runs no model and rejects it. */
    private const PROMPT = 'Ini materi kuliah atau soal pemrograman. Tulis ulang teks dan kode apa adanya, kode dalam blok kode. '
        .'Untuk diagram atau gambar, jelaskan isinya dalam satu atau dua kalimat. Tabel ditulis sebagai tabel.';

    public function __construct(
        private readonly string $key,
        private readonly string $url,
        private readonly string $tier,
        private readonly int $pollSeconds = 2,
        private readonly int $timeoutSeconds = 180,
    ) {}

    public function parse(string $path, string $mimeType, string $fileName): array
    {
        if ($this->key === '') {
            throw new MaterialParseFailed('LlamaParse API key is not set.');
        }

        try {
            $fileId = $this->client()
                ->attach('file', fopen($path, 'r'), $fileName, ['Content-Type' => $mimeType])
                ->post('/api/v1/beta/files', ['purpose' => 'parse'])
                ->throw()
                ->json('id');

            $jobId = $this->client()->post('/api/v2/parse', array_filter([
                'file_id' => $fileId,
                'tier' => $this->tier,
                'version' => 'latest',
                // Students' files are not kept in LlamaParse's 48-hour result cache.
                'disable_cache' => true,
                'agentic_options' => $this->tier === 'fast' ? null : ['custom_prompt' => self::PROMPT],
            ]))->throw()->json('id');

            return $this->waitForPages((string) $jobId);
        } catch (ConnectionException|RequestException $e) {
            throw new MaterialParseFailed('LlamaParse request failed: '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * @return list<array{page: int, markdown: string}>
     */
    private function waitForPages(string $jobId): array
    {
        $deadline = now()->addSeconds($this->timeoutSeconds);

        while (true) {
            $result = $this->client()->get("/api/v2/parse/{$jobId}", ['expand' => 'markdown'])->throw()->json();
            $status = $result['job']['status'] ?? null;

            if ($status === 'COMPLETED') {
                return $this->pages($result);
            }

            if (in_array($status, ['FAILED', 'CANCELLED'], true)) {
                throw new MaterialParseFailed('LlamaParse job '.strtolower($status).': '.($result['job']['error_message'] ?? 'no reason given'));
            }

            if (now()->greaterThan($deadline)) {
                throw new MaterialParseFailed("LlamaParse job {$jobId} did not finish in {$this->timeoutSeconds} s.");
            }

            Sleep::for($this->pollSeconds)->seconds();
        }
    }

    /**
     * @param  array<string, mixed>  $result
     * @return list<array{page: int, markdown: string}>
     */
    private function pages(array $result): array
    {
        $pages = [];

        foreach ($result['markdown']['pages'] ?? [] as $i => $page) {
            $pages[] = [
                'page' => (int) ($page['page_number'] ?? $i + 1),
                'markdown' => trim((string) ($page['markdown'] ?? '')),
            ];
        }

        if ($pages === []) {
            throw new MaterialParseFailed('LlamaParse returned no pages.');
        }

        usort($pages, fn (array $a, array $b): int => $a['page'] <=> $b['page']);

        return $pages;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl($this->url)
            ->withToken($this->key)
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(60);
    }
}
