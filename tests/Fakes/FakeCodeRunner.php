<?php

namespace Tests\Fakes;

use App\Enums\ProgrammingLanguage;
use App\Services\CodeRunner\CodeRunner;
use App\Services\CodeRunner\RunnerUnavailable;
use App\Services\CodeRunner\RunResult;
use App\Services\CodeRunner\RunStatus;

/**
 * Stand-in sandbox for the a + b problem from ProblemFactory::withTests().
 * The "code" is a keyword that picks the behaviour:
 * SUM prints a + b, ZERO prints 0, CRASH fails, SLOW times out,
 * BROKEN fails to compile, DOWN means the runner is unreachable,
 * and FIRST_ONLY is right only on the test whose a is 1.
 */
class FakeCodeRunner implements CodeRunner
{
    /** @var list<array{language: ProgrammingLanguage, code: string, stdins: list<string>, time_limit_ms: int|null}> */
    public array $calls = [];

    public function withOutputLimit(int $bytes): static
    {
        return $this;
    }

    public function run(ProgrammingLanguage $language, string $code, string $stdin = ''): RunResult
    {
        $this->calls[] = ['language' => $language, 'code' => $code, 'stdins' => [$stdin], 'time_limit_ms' => null];

        return $this->execute($code, $stdin);
    }

    public function runMany(ProgrammingLanguage $language, string $code, array $stdins, int $timeLimitMs): array
    {
        $this->calls[] = ['language' => $language, 'code' => $code, 'stdins' => $stdins, 'time_limit_ms' => $timeLimitMs];

        return array_map(fn (string $stdin): RunResult => $this->execute($code, $stdin), $stdins);
    }

    private function execute(string $code, string $stdin): RunResult
    {
        [$a, $b] = array_map('intval', preg_split('/\s+/', trim($stdin)) + [0, 0]);

        return match (trim($code)) {
            'DOWN' => throw new RunnerUnavailable('down'),
            'SUM' => $this->ok(($a + $b)."\n"),
            'FIRST_ONLY' => $this->ok(($a === 1 ? $a + $b : -1)."\n"),
            'CRASH' => new RunResult(RunStatus::RuntimeError, '', "ValueError: boom\n", 1, 12, 3000),
            'SLOW' => new RunResult(RunStatus::Timeout, '', '', null, 1000, 3000),
            'BROKEN' => new RunResult(RunStatus::CompileError, '', 'main.cpp:1: error', 1, null, null),
            default => $this->ok("0\n"),
        };
    }

    private function ok(string $stdout): RunResult
    {
        return new RunResult(RunStatus::Ok, $stdout, '', 0, 15, 3000);
    }
}
