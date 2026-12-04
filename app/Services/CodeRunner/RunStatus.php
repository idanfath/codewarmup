<?php

namespace App\Services\CodeRunner;

enum RunStatus: string
{
    /** Finished with exit code 0. */
    case Ok = 'ok';
    case CompileError = 'compile_error';
    /** Non-zero exit or crash. */
    case RuntimeError = 'runtime_error';
    case Timeout = 'timeout';
    case MemoryLimit = 'memory_limit';
    /** Printed more than the output cap. */
    case OutputLimit = 'output_limit';
}
