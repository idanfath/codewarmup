<?php

namespace App\Services\CodeRunner;

/**
 * Outcome of running code once on one input. Raw output, no verdict: comparing
 * against an expected answer is the judge's job, not the runner's.
 */
final readonly class RunResult
{
    public function __construct(
        public RunStatus $status,
        public string $stdout,
        /** Compiler output for a compile error, otherwise the program's stderr. */
        public string $stderr,
        public ?int $exitCode,
        /** Wall time of the run step in milliseconds (compile not included). */
        public ?int $timeMs,
        public ?int $memoryKb,
    ) {}

    /**
     * @return array{status: string, stdout: string, stderr: string, exit_code: int|null, time_ms: int|null, memory_kb: int|null}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'stdout' => $this->stdout,
            'stderr' => $this->stderr,
            'exit_code' => $this->exitCode,
            'time_ms' => $this->timeMs,
            'memory_kb' => $this->memoryKb,
        ];
    }
}
