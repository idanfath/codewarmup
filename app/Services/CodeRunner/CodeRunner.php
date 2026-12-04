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
     * @throws RunnerUnavailable
     */
    public function run(ProgrammingLanguage $language, string $code, string $stdin = ''): RunResult;
}
