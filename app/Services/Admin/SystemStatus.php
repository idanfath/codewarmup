<?php

namespace App\Services\Admin;

use App\Models\Material;
use App\Services\Speech\GroqTranscriber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Health of the parts the app depends on, for the admin system page.
 * Every check is cheap and fails soft: a broken part shows as down.
 */
class SystemStatus
{
    /** Written every minute by the scheduler (routes/console.php). */
    public const HEARTBEAT_KEY = 'scheduler:heartbeat';

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'piston' => $this->piston(),
            'queue' => $this->queue(),
            'scheduler' => $this->scheduler(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [
            ...$this->summary(),
            'failedJobs' => $this->failedJobs(),
            'services' => $this->services(),
            'storage' => $this->storage(),
        ];
    }

    /**
     * @return array{ok: bool, latencyMs: int|null, runtimes: list<string>}
     */
    public function piston(): array
    {
        $started = microtime(true);

        try {
            $runtimes = Http::timeout(3)->get(rtrim((string) config('services.piston.url'), '/').'/api/v2/runtimes')->throw()->json();
        } catch (Throwable) {
            return ['ok' => false, 'latencyMs' => null, 'runtimes' => []];
        }

        return [
            'ok' => true,
            'latencyMs' => (int) round((microtime(true) - $started) * 1000),
            'runtimes' => collect($runtimes)->map(fn (array $runtime): string => "{$runtime['language']} {$runtime['version']}")->sort()->values()->all(),
        ];
    }

    /**
     * @return array{pending: int, byQueue: array<string, int>, oldestSeconds: int|null, failed: int}
     */
    public function queue(): array
    {
        $jobs = DB::table('jobs');
        $oldest = (clone $jobs)->min('created_at');

        return [
            'pending' => (clone $jobs)->count(),
            'byQueue' => (clone $jobs)->selectRaw('queue, count(*) as total')->groupBy('queue')->pluck('total', 'queue')->map(fn ($total): int => (int) $total)->all(),
            'oldestSeconds' => $oldest === null ? null : max(0, now()->getTimestamp() - (int) $oldest),
            'failed' => DB::table('failed_jobs')->count(),
        ];
    }

    /**
     * @return array{ok: bool, lastRun: string|null}
     */
    public function scheduler(): array
    {
        $last = Cache::get(self::HEARTBEAT_KEY);

        return [
            'ok' => $last !== null && CarbonImmutable::parse($last)->gt(now()->subMinutes(3)),
            'lastRun' => $last,
        ];
    }

    /**
     * @return list<array{uuid: string, job: string, queue: string, error: string, failedAt: string}>
     */
    public function failedJobs(): array
    {
        return DB::table('failed_jobs')->orderByDesc('failed_at')->limit(30)->get()
            ->map(fn (object $job): array => [
                'uuid' => $job->uuid,
                'job' => class_basename((string) (json_decode($job->payload, true)['displayName'] ?? 'Job')),
                'queue' => $job->queue,
                // The first line only: the trace and arguments may hold user data.
                'error' => mb_substr(strtok((string) $job->exception, "\n") ?: '', 0, 300),
                'failedAt' => CarbonImmutable::parse($job->failed_at)->toIso8601String(),
            ])->all();
    }

    /**
     * @return list<array{name: string, ok: bool, detail: string}>
     */
    private function services(): array
    {
        $node = Process::timeout(5)->run([config('ai.generation.node_binary'), '--version']);
        $credentials = (string) config('ai.vertex.credentials');

        return [
            ['name' => 'Vertex AI (Gemini)', 'ok' => filled(config('ai.vertex.project')), 'detail' => filled(config('ai.vertex.project')) ? (is_file($credentials) ? 'Service account terpasang' : 'Memakai kredensial bawaan gcloud') : 'VERTEX_PROJECT belum diisi'],
            ['name' => 'Node (cek gambar & diagram)', 'ok' => $node->successful(), 'detail' => $node->successful() ? trim($node->output()) : 'Tidak bisa dijalankan'],
            ['name' => 'Groq (input suara)', 'ok' => GroqTranscriber::isConfigured(), 'detail' => GroqTranscriber::isConfigured() ? (string) config('ai.roles.transcribe.model') : 'GROQ_API_KEY belum diisi'],
            ['name' => 'LlamaParse (baca materi)', 'ok' => filled(config('ai.parser.llamaparse.key')), 'detail' => filled(config('ai.parser.llamaparse.key')) ? 'Tier '.config('ai.parser.llamaparse.tier') : 'LLAMAPARSE_API_KEY belum diisi'],
        ];
    }

    /**
     * @return array{materials: int, materialBytes: int}
     */
    private function storage(): array
    {
        return [
            'materials' => Material::query()->count(),
            'materialBytes' => (int) Material::query()->sum('size_bytes'),
        ];
    }
}
