import { Link, router } from '@inertiajs/react';
import { ArrowRight, ChevronRight, Sparkles, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { ScoreText } from '@/components/brand/score-text';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import type { useConfirm } from '@/hooks/use-confirm';
import { formatShortDay } from '@/lib/date';
import { cn } from '@/lib/utils';
import app from '@/routes/app';

import {
    difficultyLabel,
    difficultyTone,
    problemStatusLabel,
    problemStatusTone,
} from '../lib/difficulty';
import type { ProblemAttemptSummary, ProblemListItem } from '../types';

type ConfirmFn = ReturnType<typeof useConfirm>[0];

function StatusBadge({ status }: { status: ProblemAttemptSummary['status'] }) {
    return (
        <Badge variant={problemStatusTone[status]} dot={status === 'running'}>
            {problemStatusLabel[status]}
        </Badge>
    );
}

function AttemptRow({ attempt }: { attempt: ProblemAttemptSummary }) {
    const linkLabel =
        attempt.status === 'running' ? 'Lanjutkan' : 'Buka review';

    const mobileContent = (
        <>
            <span className="text-sm font-semibold">
                Attempt {attempt.number}
            </span>
            <StatusBadge status={attempt.status} />
            <span className="ml-auto flex items-center gap-2">
                {attempt.score !== null && (
                    <ScoreText score={attempt.score} className="text-base" />
                )}
                {attempt.url && (
                    <ChevronRight
                        className="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                )}
            </span>
        </>
    );

    return (
        <li className="border-t first:border-t-0 md:border-t-0">
            <div className="flex items-center gap-4 px-4 py-2.5 max-md:hidden">
                <span className="w-24 shrink-0 text-sm font-semibold">
                    Attempt {attempt.number}
                </span>
                <span className="w-40 shrink-0">
                    <StatusBadge status={attempt.status} />
                </span>
                <ScoreText
                    score={attempt.score}
                    className="w-20 shrink-0 text-lg"
                />
                <span className="text-sm text-muted-foreground">
                    {formatShortDay(attempt.at)}
                </span>
                {attempt.url && (
                    <Link
                        href={attempt.url}
                        className="ml-auto text-sm font-semibold text-ember-text outline-none hover:underline focus-visible:underline"
                    >
                        {linkLabel}{' '}
                        <ArrowRight
                            className="inline size-3.5"
                            aria-hidden="true"
                        />
                    </Link>
                )}
            </div>
            {attempt.url ? (
                <Link
                    href={attempt.url}
                    aria-label={`${linkLabel} attempt ${attempt.number}`}
                    className="flex items-center gap-2 py-3 outline-none focus-visible:bg-muted md:hidden"
                >
                    {mobileContent}
                </Link>
            ) : (
                <div className="flex items-center gap-2 py-3 md:hidden">
                    {mobileContent}
                </div>
            )}
        </li>
    );
}

export function ProblemCard({
    problem,
    confirm,
    runningAttemptUrl,
}: {
    problem: ProblemListItem;
    confirm: ConfirmFn;
    /** The user's running attempt, if any: only one may run at a time (F-17). */
    runningAttemptUrl: string | null;
}) {
    const runningHere = problem.attempts.find((a) => a.status === 'running');

    const askDelete = () =>
        confirm({
            title: `Hapus "${problem.title}"?`,
            description: runningHere
                ? 'Attempt yang sedang berjalan dihitung menyerah dulu, lalu soal ini beserta semua attempt, submit, dan review-nya terhapus permanen.'
                : 'Soal ini beserta semua attempt, submit, dan review-nya akan terhapus permanen.',
            confirmLabel: 'Hapus soal',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: () =>
                new Promise<void>((resolve) => {
                    router.delete(app.problems.destroy(problem.id).url, {
                        preserveScroll: true,
                        onFinish: () => resolve(),
                    });
                }),
        });

    const attemptCount = problem.attempts.length;
    const [starting, setStarting] = useState(false);

    const startAttempt = () =>
        router.post(
            app.attempts.store(problem.id).url,
            {},
            {
                onStart: () => setStarting(true),
                onFinish: () => setStarting(false),
            },
        );

    const actions = (className: string) => (
        <div className={cn('flex items-center gap-3', className)}>
            {runningHere ? (
                <Button asChild className="max-md:flex-1">
                    <Link href={runningHere.url}>Lanjutkan</Link>
                </Button>
            ) : runningAttemptUrl ? (
                // Another problem's attempt is running (F-17).
                <Button
                    variant="outline"
                    className="max-md:flex-1"
                    disabled
                    title="Selesaikan attempt yang sedang berjalan dulu"
                >
                    Attempt baru
                </Button>
            ) : (
                <Button
                    variant="outline"
                    className="max-md:flex-1"
                    disabled={starting}
                    onClick={startAttempt}
                >
                    {starting && <Spinner />}
                    {attemptCount === 0 ? 'Mulai kerjakan' : 'Attempt baru'}
                </Button>
            )}
            <Button
                variant="outline"
                size="icon"
                aria-label={`Hapus soal ${problem.title}`}
                onClick={askDelete}
                className="text-destructive hover:text-destructive"
            >
                <Trash2 aria-hidden="true" />
            </Button>
        </div>
    );

    return (
        <Card className="gap-4 max-md:gap-0 max-md:p-4">
            <div className="flex items-start justify-between gap-4">
                <div className="flex min-w-0 flex-col gap-2">
                    <h2 className="font-heading text-xl font-bold max-md:text-lg">
                        {problem.title}
                    </h2>
                    <div className="flex flex-wrap items-center gap-2">
                        {problem.topic && (
                            <Badge variant="neutral">{problem.topic}</Badge>
                        )}
                        <Badge variant={difficultyTone[problem.difficulty]}>
                            {difficultyLabel[problem.difficulty]}
                        </Badge>
                        <span className="text-xs text-muted-foreground max-md:hidden">
                            {attemptCount} attempt
                        </span>
                        {problem.generationUrl && (
                            <Link
                                href={problem.generationUrl}
                                className="inline-flex items-center gap-1 text-xs text-muted-foreground outline-none hover:text-foreground hover:underline focus-visible:underline"
                            >
                                <Sparkles
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                Proses pembuatan
                            </Link>
                        )}
                    </div>
                </div>
                <div className="flex shrink-0 items-center gap-5">
                    <div className="flex flex-col items-end">
                        <ScoreText
                            score={problem.firstAttemptScore}
                            className="text-3xl max-md:text-2xl"
                        />
                        <span className="text-xs text-muted-foreground">
                            <span className="max-md:hidden">Skor </span>attempt
                            1
                        </span>
                    </div>
                    <span
                        className="h-10 w-px bg-border max-md:hidden"
                        aria-hidden="true"
                    />
                    {actions('max-md:hidden')}
                </div>
            </div>

            {attemptCount === 0 ? (
                <p className="px-4 text-sm text-muted-foreground max-md:mt-3 max-md:border-t max-md:px-0 max-md:pt-3">
                    Belum dikerjakan.
                </p>
            ) : (
                <ul className="flex flex-col max-md:mt-3 max-md:border-t">
                    {problem.attempts.map((attempt) => (
                        <AttemptRow key={attempt.number} attempt={attempt} />
                    ))}
                </ul>
            )}

            {actions('mt-3 md:hidden')}
        </Card>
    );
}
