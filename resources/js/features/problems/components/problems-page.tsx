import { Link } from '@inertiajs/react';
import { List, Plus } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { ActiveGenerationCard } from '@/features/generation/components/active-generation';
import type { ActiveGeneration } from '@/features/generation/types';
import { useConfirm } from '@/hooks/use-confirm';
import app from '@/routes/app';

import type { ProblemListItem } from '../types';
import { ProblemCard } from './problem-card';

export function ProblemsPage({
    problems,
    runningAttemptUrl,
    activeGeneration,
}: {
    problems: ProblemListItem[];
    runningAttemptUrl: string | null;
    activeGeneration: ActiveGeneration | null;
}) {
    const [confirm, confirmDialog] = useConfirm();

    return (
        <div className="mx-auto flex w-full max-w-[952px] flex-col gap-6 max-md:gap-4">
            <div className="flex items-center justify-between gap-4">
                <h1 className="font-heading text-2xl font-bold tracking-tight md:text-4xl">
                    Soal Saya
                </h1>
                {/* Generating happens on the dashboard's generate card. */}
                <Button asChild className="max-md:hidden">
                    <Link href={app.dashboard()}>Generate soal</Link>
                </Button>
                <Button asChild size="icon" className="md:hidden">
                    <Link href={app.dashboard()} aria-label="Generate soal">
                        <Plus aria-hidden="true" />
                    </Link>
                </Button>
            </div>

            {problems.length === 0 && !activeGeneration ? (
                <div className="flex flex-col items-center justify-center gap-4 rounded-3xl border bg-card px-6 py-16 text-center">
                    <span className="grid size-14 place-items-center rounded-md bg-accent text-ember-text">
                        <List className="size-6" aria-hidden="true" />
                    </span>
                    <div className="flex flex-col gap-1">
                        <h2 className="font-heading text-xl font-bold">
                            Belum ada soal
                        </h2>
                        <p className="max-w-sm text-sm text-muted-foreground">
                            Soal yang kamu buat atau kerjakan akan muncul di
                            sini.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={app.dashboard()}>
                            Generate soal pertamamu
                        </Link>
                    </Button>
                </div>
            ) : (
                <div className="flex flex-col gap-5 max-md:gap-3">
                    {activeGeneration && (
                        <ActiveGenerationCard generation={activeGeneration} />
                    )}
                    {problems.map((problem) => (
                        <ProblemCard
                            key={problem.id}
                            problem={problem}
                            confirm={confirm}
                            runningAttemptUrl={runningAttemptUrl}
                        />
                    ))}
                </div>
            )}
            {confirmDialog}
        </div>
    );
}
