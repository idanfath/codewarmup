<?php

namespace App\Services\CodeRunner;

use App\Enums\ProgrammingLanguage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * CodeRunner backed by a self-hosted Piston (engineer-man/piston). User code
 * runs inside isolate with no network, a process cap and the limits below.
 */
class PistonRunner implements CodeRunner
{
    /**
     * Piston runtime and file name per language. C and C++ get no extension
     * because Piston's gcc package appends its own; Go needs `.go`.
     */
    private const RUNTIMES = [
        'python' => ['python', 'main.py'],
        'cpp' => ['c++', 'main'],
        'c' => ['c', 'main'],
        'java' => ['java', 'Main.java'],
        'javascript' => ['javascript', 'main.js'],
        'go' => ['go', 'main.go'],
    ];

    /** Exit code of a process killed with SIGKILL, which is what the memory cap sends. */
    private const KILLED = 137;

    public function __construct(
        private readonly string $url,
        private readonly int $runTimeoutMs,
        private readonly int $compileTimeoutMs,
        private readonly int $memoryLimitBytes,
        /** Highest run_timeout the Piston server accepts (its PISTON_RUN_TIMEOUT). */
        private readonly int $maxRunTimeoutMs = 10000,
        /**
         * Most stdout a run may print. The server's own cap
         * (PISTON_OUTPUT_MAX_SIZE) is higher so generator scripts fit.
         */
        private int $outputLimitBytes = 65536,
    ) {}

    public function withOutputLimit(int $bytes): static
    {
        $runner = clone $this;
        $runner->outputLimitBytes = $bytes;

        return $runner;
    }

    public function run(ProgrammingLanguage $language, string $code, string $stdin = ''): RunResult
    {
        try {
            $response = $this->request()
                ->post('/api/v2/execute', $this->payload($language, $code, $stdin, $this->runTimeoutMs))
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new RunnerUnavailable('Piston request failed.', previous: $e);
        }

        return $this->result($response);
    }

    public function runMany(ProgrammingLanguage $language, string $code, array $stdins, int $timeLimitMs): array
    {
        $timeLimitMs = max(1, min($timeLimitMs, $this->maxRunTimeoutMs));

        $responses = Http::pool(fn (Pool $pool): array => array_map(
            fn (string $stdin) => $this->request($pool)
                ->post('/api/v2/execute', $this->payload($language, $code, $stdin, $timeLimitMs)),
            $stdins,
        ));

        // The pool lists responses in the order they finished; the keys are
        // the request order, so map back through them.
        return array_map(function (int $index) use ($responses): RunResult {
            $response = $responses[$index] ?? null;

            if (! $response instanceof Response || $response->failed()) {
                throw new RunnerUnavailable('Piston request failed.', previous: $response instanceof Throwable ? $response : null);
            }

            return $this->result($response);
        }, array_keys($stdins));
    }

    private function request(?Pool $pool = null): PendingRequest
    {
        return ($pool ? $pool->baseUrl($this->url) : Http::baseUrl($this->url))
            ->acceptJson()
            ->connectTimeout(3)
            // Compile + run + slack; the sandbox enforces the real limits.
            ->timeout((int) ceil(($this->compileTimeoutMs + $this->maxRunTimeoutMs) / 1000) + 5);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ProgrammingLanguage $language, string $code, string $stdin, int $timeLimitMs): array
    {
        [$runtime, $fileName] = self::RUNTIMES[$language->value];

        return [
            'language' => $runtime,
            'version' => '*',
            'files' => [['name' => $fileName, 'content' => $code]],
            'stdin' => $stdin,
            'run_timeout' => $timeLimitMs,
            // The wall limit is the real one. CPU time can exceed wall time
            // (the JVM starts several threads), so it gets twice the room.
            'run_cpu_time' => min($timeLimitMs * 2, $this->maxRunTimeoutMs),
            'compile_timeout' => $this->compileTimeoutMs,
            'run_memory_limit' => $this->memoryLimitBytes,
        ];
    }

    private function result(Response $response): RunResult
    {
        $compile = $response->json('compile');

        if (is_array($compile) && ($compile['code'] ?? 0) !== 0) {
            return new RunResult(
                status: RunStatus::CompileError,
                stdout: '',
                stderr: $this->cleanCompilerOutput((string) ($compile['stderr'] ?? $compile['output'] ?? '')),
                exitCode: $compile['code'] ?? null,
                timeMs: null,
                memoryKb: null,
            );
        }

        $run = $response->json('run');

        if (! is_array($run)) {
            throw new RunnerUnavailable('Piston returned no run result.');
        }

        $memory = isset($run['memory']) ? (int) $run['memory'] : null;
        $stdout = (string) ($run['stdout'] ?? '');
        $tooLong = strlen($stdout) > $this->outputLimitBytes;

        return new RunResult(
            status: $tooLong ? RunStatus::OutputLimit : $this->status($run, $memory),
            stdout: $tooLong ? substr($stdout, 0, $this->outputLimitBytes) : $stdout,
            stderr: (string) ($run['stderr'] ?? ''),
            exitCode: $run['code'] ?? null,
            timeMs: isset($run['wall_time']) ? (int) $run['wall_time'] : null,
            memoryKb: $memory !== null ? intdiv($memory, 1000) : null,
        );
    }

    /**
     * @param  array<string, mixed>  $run
     */
    private function status(array $run, ?int $memory): RunStatus
    {
        return match (true) {
            ($run['status'] ?? null) === 'TO' => RunStatus::Timeout,
            in_array($run['status'] ?? null, ['OL', 'EL'], true) => RunStatus::OutputLimit,
            ($run['code'] ?? null) === self::KILLED && $memory !== null
                && $memory >= $this->memoryLimitBytes * 0.95 => RunStatus::MemoryLimit,
            ($run['code'] ?? null) === 0 => RunStatus::Ok,
            default => RunStatus::RuntimeError,
        };
    }

    /** Drops Piston's own follow-up noise and its doubled file extension. */
    private function cleanCompilerOutput(string $output): string
    {
        $lines = array_filter(
            explode("\n", $output),
            fn (string $line): bool => ! str_starts_with($line, 'chmod: cannot access'),
        );

        return str_replace(['main.cpp.cpp', 'main.c.c'], ['main.cpp', 'main.c'], implode("\n", $lines));
    }
}
