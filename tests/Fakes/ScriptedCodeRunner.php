<?php

namespace Tests\Fakes;

use App\Enums\ProgrammingLanguage;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;
use Closure;

/**
 * Sandbox whose behaviour a test scripts with a closure:
 * fn (string $code, string $stdin, int $outputLimit): RunResult|string.
 * A string return is an Ok run that printed it.
 */
class ScriptedCodeRunner implements CodeRunner
{
    /** @var list<array{language: ProgrammingLanguage, code: string, stdin: string, output_limit: int, time_limit_ms: int|null}> */
    public array $calls = [];

    public function __construct(
        private Closure $script,
        private int $outputLimit = 65536,
        private ?ScriptedCodeRunner $parent = null,
    ) {}

    public function withOutputLimit(int $bytes): static
    {
        return new static($this->script, $bytes, $this->parent ?? $this);
    }

    public function run(ProgrammingLanguage $language, string $code, string $stdin = ''): RunResult
    {
        return $this->execute($language, $code, $stdin, null);
    }

    public function runMany(ProgrammingLanguage $language, string $code, array $stdins, int $timeLimitMs): array
    {
        return array_map(fn (string $stdin): RunResult => $this->execute($language, $code, $stdin, $timeLimitMs), $stdins);
    }

    private function execute(ProgrammingLanguage $language, string $code, string $stdin, ?int $timeLimitMs): RunResult
    {
        $recorder = $this->parent ?? $this;
        $recorder->calls[] = ['language' => $language, 'code' => $code, 'stdin' => $stdin, 'output_limit' => $this->outputLimit, 'time_limit_ms' => $timeLimitMs];

        $result = ($this->script)($code, $stdin, $this->outputLimit);

        return is_string($result) ? new RunResult(RunStatus::Ok, $result, '', 0, 100, 3000) : $result;
    }
}
