import { cn } from '@/lib/utils';

import { verdictLabel } from '../lib/verdicts';
import type { TestDetail as TestDetailData } from '../types';

function shown(text: string): string {
    const trimmed = text.replace(/\n$/, '');

    return trimmed === '' ? '(kosong)' : trimmed;
}

function Field({
    label,
    text,
    tone,
    className,
}: {
    label: string;
    text: string;
    tone?: 'error';
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex min-w-0 flex-col gap-1 rounded-md bg-card px-3 py-2',
                className,
            )}
        >
            <span className="text-xs font-semibold text-muted-foreground">
                {label}
            </span>
            <pre
                className={cn(
                    'max-h-40 overflow-auto font-mono text-[13px] leading-relaxed break-words whitespace-pre-wrap',
                    tone === 'error' && 'text-destructive',
                )}
            >
                {text}
            </pre>
        </div>
    );
}

/** One test in full: what went in, what was expected, what came out. */
export function TestDetail({
    test,
    title,
}: {
    test: TestDetailData;
    title: string;
}) {
    const passed = test.verdict === 'passed';
    const crashed =
        test.verdict === 'runtime_error' || test.verdict === 'compile_error';
    // A crash or a compile error explains itself in stderr.
    const showsStderr = crashed && test.stderr !== '';
    const output = showsStderr ? test.stderr : test.actual;

    return (
        <div
            className={cn(
                'flex flex-col gap-3 rounded-2xl p-3 md:p-4',
                passed ? 'bg-success-soft' : 'bg-destructive-soft',
            )}
        >
            <div className="flex flex-wrap items-center gap-2">
                <span
                    className={cn(
                        'text-sm font-semibold',
                        passed ? 'text-success' : 'text-destructive',
                    )}
                >
                    {title}
                </span>
                <span className="rounded-full bg-card px-2.5 py-0.5 text-xs font-semibold">
                    {verdictLabel[test.verdict]}
                </span>
            </div>
            {test.verdict === 'compile_error' ? (
                <Field
                    label="Pesan compiler"
                    text={shown(test.stderr)}
                    tone="error"
                />
            ) : (
                // A stack trace needs the full width; short outputs sit in a third column.
                <div
                    className={cn(
                        'grid gap-2',
                        showsStderr ? 'sm:grid-cols-2' : 'lg:grid-cols-3',
                    )}
                >
                    <Field label="Input" text={shown(test.input)} />
                    <Field label="Diharapkan" text={shown(test.expected)} />
                    <Field
                        className={cn(showsStderr && 'sm:col-span-2')}
                        label="Output kamu"
                        text={
                            test.verdict === 'timeout'
                                ? 'Program tidak selesai dalam batas waktu.'
                                : shown(output)
                        }
                        tone={passed ? undefined : 'error'}
                    />
                </div>
            )}
        </div>
    );
}
