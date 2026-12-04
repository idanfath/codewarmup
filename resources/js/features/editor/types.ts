export type RunStatus =
    | 'ok'
    | 'compile_error'
    | 'runtime_error'
    | 'timeout'
    | 'memory_limit'
    | 'output_limit';

/** Mirrors App\Services\CodeRunner\RunResult::toArray(). */
export type RunResult = {
    status: RunStatus;
    stdout: string;
    stderr: string;
    exit_code: number | null;
    time_ms: number | null;
    memory_kb: number | null;
};
