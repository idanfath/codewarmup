import { CircleAlert, Clock, Cpu } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

import type { useRunCode } from '../hooks/use-run-code';
import type { RunResult, RunStatus } from '../types';

const statusInfo: Record<
    RunStatus,
    { label: string; variant: 'success' | 'destructive' | 'warning' }
> = {
    ok: { label: 'Selesai', variant: 'success' },
    compile_error: { label: 'Gagal compile', variant: 'destructive' },
    runtime_error: { label: 'Error saat berjalan', variant: 'destructive' },
    timeout: { label: 'Melebihi batas waktu', variant: 'warning' },
    memory_limit: { label: 'Melebihi batas memori', variant: 'warning' },
    output_limit: { label: 'Output terlalu panjang', variant: 'warning' },
};

const hints: Partial<Record<RunStatus, string>> = {
    timeout:
        'Program berjalan lebih dari 3 detik. Cek loop yang tidak berhenti, atau program yang menunggu input yang tidak ada.',
    memory_limit:
        'Program memakai lebih dari 256 MB. Cek array atau list yang terlalu besar.',
    output_limit: 'Output dipotong di 64 KB. Cek print di dalam loop.',
};

function formatMemory(kb: number): string {
    return kb >= 1000
        ? `${(kb / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`
        : `${kb} KB`;
}

function Block({
    label,
    text,
    tone,
}: {
    label: string;
    text: string;
    tone?: 'error';
}) {
    return (
        <div className="flex min-w-0 flex-col gap-1.5">
            <span className="text-xs font-semibold text-muted-foreground">
                {label}
            </span>
            <pre
                className={cn(
                    'max-h-72 overflow-auto rounded-md border bg-muted/40 px-3 py-2.5 font-mono text-[13px] leading-relaxed break-words whitespace-pre-wrap',
                    tone === 'error' &&
                        'border-destructive/30 bg-destructive-soft/50 text-destructive',
                )}
            >
                {text}
            </pre>
        </div>
    );
}

function Result({ result }: { result: RunResult }) {
    const info = statusInfo[result.status];
    const hint = hints[result.status];
    const showExit =
        result.status === 'runtime_error' && result.exit_code !== null;

    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                <Badge variant={info.variant}>{info.label}</Badge>
                {showExit && (
                    <span className="font-mono text-xs text-muted-foreground">
                        exit code {result.exit_code}
                    </span>
                )}
                {result.time_ms !== null && (
                    <span className="inline-flex items-center gap-1 font-mono text-xs text-muted-foreground">
                        <Clock className="size-3.5" aria-hidden="true" />
                        {result.time_ms} ms
                    </span>
                )}
                {result.memory_kb !== null &&
                    result.status !== 'compile_error' && (
                        <span className="inline-flex items-center gap-1 font-mono text-xs text-muted-foreground">
                            <Cpu className="size-3.5" aria-hidden="true" />
                            {formatMemory(result.memory_kb)}
                        </span>
                    )}
            </div>
            {hint && <p className="text-sm text-muted-foreground">{hint}</p>}
            {result.status !== 'compile_error' && (
                <Block
                    label="Output (stdout)"
                    text={
                        result.stdout === ''
                            ? '(tidak ada output)'
                            : result.stdout
                    }
                />
            )}
            {result.stderr !== '' && (
                <Block
                    label={
                        result.status === 'compile_error'
                            ? 'Pesan compiler'
                            : 'Error (stderr)'
                    }
                    text={result.stderr}
                    tone="error"
                />
            )}
        </div>
    );
}

/** Raw output of a run with own input (SRS F-25): no verdict, nothing saved. */
export function RunOutput({
    state,
}: {
    state: ReturnType<typeof useRunCode>['state'];
}) {
    return (
        <div aria-live="polite" className="min-w-0">
            {state.kind === 'idle' && (
                <p className="text-sm text-muted-foreground">
                    Tekan{' '}
                    <span className="font-semibold text-foreground">
                        Jalankan
                    </span>{' '}
                    untuk melihat output di sini.
                </p>
            )}
            {state.kind === 'running' && (
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <Spinner />
                    Menjalankan kode…
                </p>
            )}
            {state.kind === 'error' && (
                <p className="flex items-start gap-2 rounded-md bg-destructive-soft px-3 py-2.5 text-sm text-destructive">
                    <CircleAlert
                        className="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    {state.message}
                </p>
            )}
            {state.kind === 'done' && <Result result={state.result} />}
        </div>
    );
}
