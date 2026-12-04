<?php

namespace App\Services\CodeRunner;

use App\Enums\ProgrammingLanguage;

/**
 * Runs user code in an isolated sandbox (SRS NF-01). The app only talks to
 * this interface, so the sandbox behind it (Piston today) can be swapped.
 */
interface CodeRunner
{
    /**
     * One run with the default limits ("Jalankan" with your own input).
     *
     * @throws RunnerUnavailable
     */
    public function run(ProgrammingLanguage $language, string $code, string $stdin = ''): RunResult;

    /**
     * The same code on several inputs at once (judging). Results come back
     * in the order of $stdins. $timeLimitMs is the wall-clock limit per run.
     *
     * @param  list<string>  $stdins
     * @return list<RunResult>
     *
     * @throws RunnerUnavailable when any run could not be done
     */
    public function runMany(ProgrammingLanguage $language, string $code, array $stdins, int $timeLimitMs): array;

    /**
     * The same runner with another stdout cap. The default is the judge's
     * cap for user code; generator scripts that print test inputs need more.
     */
    public function withOutputLimit(int $bytes): static;
}
