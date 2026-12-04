<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Verdict of one test case in a submit. Stored inside snapshots.test_results,
 * so it has no column of its own.
 */
enum TestVerdict: string
{
    use HasValues;

    case Passed = 'passed';
    case Wrong = 'wrong';
    case RuntimeError = 'runtime_error';
    case Timeout = 'timeout';
    case CompileError = 'compile_error';
}
