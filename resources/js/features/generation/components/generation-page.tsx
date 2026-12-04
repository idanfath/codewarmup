import { router, usePoll } from '@inertiajs/react';
import { MoreVertical } from 'lucide-react';
import { useEffect, useState } from 'react';

import { StepList, StepRow } from '@/components/brand/step-list';
import { MobilePageBar } from '@/components/layout/mobile-page-bar';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import app from '@/routes/app';
import { generationHeading, generationSteps } from '../lib/steps';
import type { Generation } from '../types';
import { ActivityFeed } from './activity-feed';
import { AnsweredQuestions } from './answered-questions';
import { EndedCard } from './ended-card';
import { QuestionCard } from './question-card';
import { ReadyCard } from './ready-card';

const POLL_MS = 2000;

export function GenerationPage({ generation }: { generation: Generation }) {
    const [confirmCancel, setConfirmCancel] = useState(false);
    const working =
        generation.status === 'queued' || generation.status === 'running';
    const cancellable = working || generation.status === 'awaiting_answer';
    const ended = ['failed', 'expired', 'cancelled'].includes(
        generation.status,
    );

    // Progress comes from the queue worker; the page asks for it while it runs.
    const { stop, start } = usePoll(
        POLL_MS,
        { only: ['generation'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (working) {
            start();
        }

        return stop;
    }, [working, start, stop]);

    const cancel = () => router.post(app.generations.cancel.url(generation.id));

    return (
        <>
            <MobilePageBar
                title="Generate soal"
                backHref={app.dashboard.url()}
                className="md:hidden"
                actions={
                    cancellable ? (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Menu generate"
                                >
                                    <MoreVertical />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem
                                    variant="destructive"
                                    onSelect={() => setConfirmCancel(true)}
                                >
                                    Batalkan generate
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    ) : undefined
                }
            />
            <div
                className={
                    'mx-auto flex w-full max-w-3xl flex-col gap-5 max-md:gap-4 max-md:px-4 max-md:py-2 ' +
                    (generation.status === 'awaiting_answer'
                        ? 'max-md:pb-[calc(6rem+env(safe-area-inset-bottom))]'
                        : 'max-md:pb-8')
                }
            >
                <h1 className="font-heading text-3xl font-bold tracking-tight max-md:text-2xl">
                    {generationHeading(generation)}
                </h1>
                <Card className="max-md:p-4" aria-live="polite">
                    <StepList>
                        {generationSteps(generation).map((step) => (
                            <StepRow
                                key={step.key}
                                title={step.title}
                                description={step.description}
                                status={step.status}
                                badge={step.badge}
                            >
                                {step.key === 'question' &&
                                    generation.answers && (
                                        <AnsweredQuestions
                                            questions={
                                                generation.questions ?? []
                                            }
                                            answers={generation.answers}
                                        />
                                    )}
                                {step.key === 'draft' && (
                                    <ActivityFeed
                                        activity={generation.activity}
                                        working={working}
                                    />
                                )}
                            </StepRow>
                        ))}
                    </StepList>
                </Card>
                {generation.failedFiles.length > 0 && (
                    <p className="rounded-lg bg-warning-soft p-4 text-sm text-warning">
                        {generation.failedFiles.join(', ')} tidak bisa dibaca
                        sebagai teks. AI tetap melihat file aslinya sebagai
                        gambar.
                    </p>
                )}
                {generation.status === 'awaiting_answer' && (
                    <QuestionCard
                        generation={generation}
                        onCancel={() => setConfirmCancel(true)}
                    />
                )}
                {generation.problem && (
                    <ReadyCard problem={generation.problem} />
                )}
                {ended && <EndedCard generation={generation} />}
                {working && (
                    <div className="flex items-center justify-between gap-4 text-sm text-muted-foreground max-md:hidden">
                        <span>
                            Biasanya selesai dalam beberapa menit. Halaman ini
                            boleh kamu tinggal.
                        </span>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setConfirmCancel(true)}
                        >
                            Batalkan
                        </Button>
                    </div>
                )}
                {working && (
                    <p className="text-sm text-muted-foreground md:hidden">
                        Biasanya selesai dalam beberapa menit. Halaman ini boleh
                        kamu tinggal.
                    </p>
                )}
            </div>
            <AlertDialog open={confirmCancel} onOpenChange={setConfirmCancel}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Batalkan generate?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Soal ini berhenti dibuat dan tidak disimpan. Kamu
                            bisa generate lagi kapan saja.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Lanjutkan</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            onClick={cancel}
                        >
                            Batalkan generate
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}
