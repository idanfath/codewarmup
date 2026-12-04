<?php

namespace App\Services\CodeRunner;

use App\Enums\ProgrammingLanguage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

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
    ) {}

    public function run(ProgrammingLanguage $language, string $code, string $stdin = ''): RunResult
    {
        [$runtime, $fileName] = self::RUNTIMES[$language->value];

        try {
            $response = Http::baseUrl($this->url)
                ->acceptJson()
                ->connectTimeout(3)
                // Compile + run + slack; the sandbox enforces the real limits.
                ->timeout((int) ceil(($this->compileTimeoutMs + $this->runTimeoutMs) / 1000) + 5)
                ->post('/api/v2/execute', [
                    'language' => $runtime,
                    'version' => '*',
                    'files' => [['name' => $fileName, 'content' => $code]],
                    'stdin' => $stdin,
                    'run_timeout' => $this->runTimeoutMs,
                    'compile_timeout' => $this->compileTimeoutMs,
                    'run_memory_limit' => $this->memoryLimitBytes,
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new RunnerUnavailable('Piston request failed.', previous: $e);
        }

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

        return new RunResult(
            status: $this->status($run, $memory),
            stdout: (string) ($run['stdout'] ?? ''),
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
