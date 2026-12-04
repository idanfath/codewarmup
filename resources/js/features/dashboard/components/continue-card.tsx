import { Link } from '@inertiajs/react';
import { ArrowRight, Clock } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, WarmBox } from '@/components/ui/card';
import {
    difficultyLabel,
    difficultyTone,
} from '@/features/problems/lib/difficulty';
import { formatAgo } from '@/lib/date';
import { cn } from '@/lib/utils';
import type { ContinueAttempt, TestStatus } from '../types';

const segmentTone: Record<TestStatus, string> = {
    passed: 'bg-success',
    failed: 'bg-destructive',
    pending: 'bg-muted',
};

export function ContinueCard({ attempt }: { attempt: ContinueAttempt | null }) {
    if (!attempt) {
        return (
            <Card className="max-md:hidden">
                <p className="font-mono text-xs tracking-wider text-muted-foreground">
                    LANJUTKAN
                </p>
                <p className="text-sm text-muted-foreground">
                    Belum ada soal yang sedang dikerjakan.
                </p>
            </Card>
        );
    }

    return (
        <>
            <Card className="max-md:hidden">
                <p className="font-mono text-xs tracking-wider text-muted-foreground">
                    LANJUTKAN
                </p>
                <h2 className="font-heading text-xl font-bold tracking-tight">
                    {attempt.title}
                </h2>
                <div className="flex flex-wrap gap-2">
                    <Badge variant="warning" dot>
                        Sedang dikerjakan
                    </Badge>
                    <Badge variant="neutral">{attempt.topic}</Badge>
                    <Badge variant={difficultyTone[attempt.difficulty]}>
                        {difficultyLabel[attempt.difficulty]}
                    </Badge>
                </div>
                <WarmBox className="flex flex-col gap-2.5">
                    <div className="flex items-center justify-between text-sm font-semibold">
                        <span>Submit terakhir</span>
                        <span className="font-mono text-xs font-normal">
                            {attempt.passed}/{attempt.total} test
                        </span>
                    </div>
                    <div
                        role="img"
                        aria-label={`${attempt.passed} dari ${attempt.total} test lolos`}
                        className="flex gap-1"
                    >
                        {attempt.tests.map((status, index) => (
                            <span
                                key={index}
                                className={cn(
                                    'h-1.5 flex-1 rounded-full',
                                    segmentTone[status],
                                )}
                            />
                        ))}
                    </div>
                    <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <Clock className="size-3.5" aria-hidden="true" />
                        {attempt.submitCount} submit, mulai{' '}
                        {formatAgo(attempt.startedAt)}
                    </p>
                </WarmBox>
                <Button asChild>
                    <Link href={attempt.url}>Lanjutkan mengerjakan</Link>
                </Button>
            </Card>

            <Link
                href={attempt.url}
                className="flex items-center justify-between gap-3 rounded-lg border border-primary bg-card p-4 outline-none focus-visible:ring-3 focus-visible:ring-primary/20 md:hidden"
            >
                <span className="flex min-w-0 flex-col gap-2">
                    <span className="truncate font-heading font-bold">
                        {attempt.title}
                    </span>
                    <span className="flex items-center gap-2">
                        <Badge variant="warning" dot>
                            Sedang dikerjakan
                        </Badge>
                        <span className="font-mono text-xs text-muted-foreground">
                            {attempt.passed}/{attempt.total} test
                        </span>
                    </span>
                </span>
                <ArrowRight
                    className="size-5 shrink-0 text-ember-text"
                    aria-hidden="true"
                />
            </Link>
        </>
    );
}
