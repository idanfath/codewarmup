import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

import { ScoreText } from '@/components/brand/score-text';
import { Badge } from '@/components/ui/badge';
import { Card, CardTitle } from '@/components/ui/card';
import { ActiveGenerationRow } from '@/features/generation/components/active-generation';
import type { ActiveGeneration } from '@/features/generation/types';
import {
    difficultyLabel,
    difficultyTone,
    problemStatusLabel,
    problemStatusTone,
} from '@/features/problems/lib/difficulty';
import app from '@/routes/app';
import type { RecentProblem } from '../types';

function ProblemRow({ problem }: { problem: RecentProblem }) {
    const statusBadge = (
        <Badge
            variant={problemStatusTone[problem.status]}
            dot={problem.status === 'running'}
        >
            {problemStatusLabel[problem.status]}
        </Badge>
    );

    return (
        <li className="flex items-center justify-between gap-4 border-t py-4 first:border-t-0 first:pt-0 last:pb-0 max-md:py-3">
            <div className="flex min-w-0 flex-col gap-2">
                <Link
                    href={problem.url}
                    className="truncate font-semibold outline-none hover:underline focus-visible:underline"
                >
                    {problem.title}
                </Link>
                <div className="flex flex-wrap items-center gap-2">
                    <span className="md:hidden">{statusBadge}</span>
                    <Badge variant="neutral" className="max-md:hidden">
                        {problem.topic}
                    </Badge>
                    <Badge variant={difficultyTone[problem.difficulty]}>
                        {difficultyLabel[problem.difficulty]}
                    </Badge>
                    <span className="text-xs text-muted-foreground max-md:hidden">
                        {problem.attemptCount} attempt
                    </span>
                </div>
            </div>
            <div className="flex shrink-0 items-center">
                <span className="flex w-40 justify-end max-md:hidden">
                    {statusBadge}
                </span>
                <ScoreText
                    score={problem.score}
                    className="text-xl md:w-20 md:text-right"
                />
                <Link
                    href={problem.url}
                    className="w-16 text-right text-sm font-semibold text-ember-text outline-none hover:underline focus-visible:underline max-md:hidden"
                >
                    Buka{' '}
                    <ArrowRight
                        className="inline size-3.5"
                        aria-hidden="true"
                    />
                </Link>
            </div>
        </li>
    );
}

export function RecentProblems({
    problems,
    activeGeneration,
}: {
    problems: RecentProblem[];
    activeGeneration: ActiveGeneration | null;
}) {
    return (
        <Card className="gap-5 max-md:gap-3 max-md:p-4">
            <div className="flex items-center justify-between gap-4">
                <CardTitle>Soal terbaru</CardTitle>
                <Link
                    href={app.problems.index()}
                    className="text-sm font-semibold text-ember-text outline-none hover:underline focus-visible:underline"
                >
                    <span className="max-md:hidden">
                        Lihat semua di Soal Saya{' '}
                        <ArrowRight
                            className="inline size-3.5"
                            aria-hidden="true"
                        />
                    </span>
                    <span className="md:hidden">Semua</span>
                </Link>
            </div>
            {problems.length === 0 && !activeGeneration ? (
                <p className="text-sm text-muted-foreground">
                    Belum ada soal. Generate soal pertamamu di atas.
                </p>
            ) : (
                <ul className="flex flex-col border-t pt-4 max-md:pt-3">
                    {activeGeneration && (
                        <ActiveGenerationRow generation={activeGeneration} />
                    )}
                    {problems
                        .slice(0, activeGeneration ? 4 : 5)
                        .map((problem) => (
                            <ProblemRow key={problem.id} problem={problem} />
                        ))}
                </ul>
            )}
        </Card>
    );
}
