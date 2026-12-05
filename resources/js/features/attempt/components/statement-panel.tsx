import { Link } from '@inertiajs/react';
import { Clock, Code2, Lightbulb, Sparkles } from 'lucide-react';
import { useEffect, useRef } from 'react';

import { Markdown } from '@/components/markdown';
import { Badge } from '@/components/ui/badge';
import {
    difficultyLabel,
    difficultyTone,
} from '@/features/problems/lib/difficulty';
import { cn } from '@/lib/utils';

import { formatSeconds } from '../lib/verdicts';
import type { WorkPageProps } from '../types';

function SampleCard({
    index,
    input,
    output,
}: {
    index: number;
    input: string;
    output: string;
}) {
    return (
        <div className="flex flex-col gap-3 rounded-2xl border bg-card p-4 md:p-5">
            <span className="font-mono text-xs font-semibold tracking-widest text-muted-foreground uppercase">
                Contoh {index}
            </span>
            <div className="grid gap-3 sm:grid-cols-2">
                {(
                    [
                        ['Input', input],
                        ['Output', output],
                    ] as const
                ).map(([label, text]) => (
                    <div key={label} className="flex min-w-0 flex-col gap-1">
                        <span className="text-xs font-semibold text-muted-foreground">
                            {label}
                        </span>
                        <pre className="max-h-48 overflow-auto rounded-md bg-muted/50 px-3 py-2 font-mono text-[13px] leading-relaxed whitespace-pre">
                            {text.replace(/\n$/, '') || ' '}
                        </pre>
                    </div>
                ))}
            </div>
        </div>
    );
}

/**
 * The left side of the problem page: title, badges, statement, the samples
 * (the first two tests, SRS 6.4.5) and the hints opened so far.
 */
export function StatementPanel({
    problem,
    hints,
    showTitle = true,
    className,
    highlightHint = null,
}: {
    problem: WorkPageProps['problem'];
    hints: WorkPageProps['attempt']['hints'];
    showTitle?: boolean;
    className?: string;
    /** A hint just opened: scrolled into view and briefly ringed. */
    highlightHint?: number | null;
}) {
    const highlighted = useRef<HTMLDivElement>(null);

    useEffect(() => {
        highlighted.current?.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                .matches
                ? 'auto'
                : 'smooth',
            block: 'center',
        });
    }, [highlightHint]);

    return (
        <article className={cn('flex flex-col gap-5', className)}>
            <header className="flex flex-col gap-3">
                {showTitle && (
                    <h1 className="font-heading text-2xl font-bold tracking-tight md:text-3xl">
                        {problem.title}
                    </h1>
                )}
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant={difficultyTone[problem.difficulty]}>
                        {difficultyLabel[problem.difficulty]}
                    </Badge>
                    {problem.topics.map((topic) => (
                        <Badge key={topic} variant="accent">
                            {topic}
                        </Badge>
                    ))}
                    <Badge variant="neutral">
                        <Code2 aria-hidden="true" />
                        Bahasa bebas, stdin/stdout
                    </Badge>
                    <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                        <Clock className="size-3.5" aria-hidden="true" />
                        Batas waktu {formatSeconds(problem.timeLimitMs)}
                    </span>
                    {problem.generationUrl && (
                        <Link
                            href={problem.generationUrl}
                            className="inline-flex items-center gap-1 text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                        >
                            <Sparkles className="size-3.5" aria-hidden="true" />
                            Lihat proses pembuatan
                        </Link>
                    )}
                </div>
            </header>

            <Markdown className="text-[15px]">{problem.statementMd}</Markdown>

            {problem.samples.length > 0 && (
                <div className="flex flex-col gap-3">
                    {problem.samples.map((sample, i) => (
                        <SampleCard
                            key={sample.position}
                            index={i + 1}
                            input={sample.input}
                            output={sample.output}
                        />
                    ))}
                </div>
            )}

            {hints.length > 0 && (
                <section
                    aria-label="Hint yang sudah dibuka"
                    className="flex flex-col gap-2"
                >
                    {hints.map((hint) => (
                        <div
                            key={hint.level}
                            ref={
                                hint.level === highlightHint
                                    ? highlighted
                                    : undefined
                            }
                            className={cn(
                                'flex scroll-m-4 gap-3 rounded-2xl bg-surface-warm p-4',
                                hint.level === highlightHint &&
                                    'animate-hint-flash motion-reduce:animate-none motion-reduce:ring-2 motion-reduce:ring-primary',
                            )}
                        >
                            <Lightbulb
                                className="mt-0.5 size-4 shrink-0 text-ember-text"
                                aria-hidden="true"
                            />
                            <div className="flex flex-col gap-1">
                                <span className="text-xs font-semibold text-ember-text">
                                    Hint {hint.level}
                                </span>
                                <Markdown>{hint.text}</Markdown>
                            </div>
                        </div>
                    ))}
                </section>
            )}
        </article>
    );
}
