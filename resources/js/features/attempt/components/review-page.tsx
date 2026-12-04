import { Link, router } from '@inertiajs/react';
import { ChevronDown, Lightbulb, Maximize2, Sparkles } from 'lucide-react';
import { Fragment, useMemo, useState } from 'react';

import { LanguageIcon } from '@/components/brand/language-icon';
import { languages } from '@/components/brand/languages';
import type { LanguageId } from '@/components/brand/languages';
import { ScoreRing } from '@/components/brand/score-ring';
import { Markdown } from '@/components/markdown';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { highlightLines } from '@/features/editor/lib/highlight';
import { cn } from '@/lib/utils';
import app from '@/routes/app';

import type { ReviewPageProps } from '../types';
import { TestDetail } from './test-detail';

type Submit = ReviewPageProps['submits'][number];
type Hint = ReviewPageProps['hints'][number];

/** "Lolos semua test. Poin berkurang dari 2 submit gagal dan 1 hint." */
function scoreSummary({ attempt, submits, hints }: ReviewPageProps): string {
    const failed = submits.filter((s) => s.passed < s.total).length;
    const losses = [
        failed > 0 && `${failed} submit gagal`,
        hints.length > 0 && `${hints.length} hint`,
    ].filter(Boolean);
    const lost =
        losses.length > 0
            ? ` Poin berkurang dari ${losses.join(' dan ')}.`
            : ' Tanpa potongan poin.';

    if (attempt.status === 'passed') {
        return `Lolos semua test.${lost}`;
    }

    return submits.length > 0
        ? `Menyerah. Skor dasar dihitung dari submit terbaik.${lost}`
        : `Menyerah sebelum submit.${lost}`;
}

function formatTime(iso: string | null): string {
    return iso
        ? new Date(iso).toLocaleTimeString('id-ID', {
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';
}

/** Short opening of the editorial for the card: first paragraph only. */
function editorialExcerpt(markdown: string): string {
    const paragraph = markdown
        .split(/\n\s*\n/)
        .map((block) => block.trim())
        .find((block) => block !== '' && !/^(#|```|\||-|\d+\.)/.test(block));

    return paragraph ?? '';
}

function ScoreCard(props: ReviewPageProps) {
    const { attempt, problem, submits, hints } = props;
    // Finished attempts always have one; old or hand-made rows may not.
    const breakdown = attempt.breakdown;
    const best = submits.reduce((max, s) => Math.max(max, s.passed), 0);
    const passed = attempt.status === 'passed';

    const rows: [string, string][] = [
        ['Test lolos', `${best}/${problem.testCount}`],
        [
            'Jumlah submit',
            `${submits.length}${breakdown?.submit_penalty ? ` (−${breakdown.submit_penalty})` : ''}`,
        ],
        [
            'Hint dibuka',
            `${hints.length} dari ${problem.hintCount}${breakdown?.hint_penalty ? ` (−${breakdown.hint_penalty})` : ''}`,
        ],
        [
            'Menyerah',
            passed
                ? 'Tidak'
                : breakdown
                  ? `Ya (skor dasar ${breakdown.base})`
                  : 'Ya',
        ],
    ];

    return (
        <Card className="gap-4 p-5">
            <span className="font-mono text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                Skor
            </span>
            <div className="flex items-center gap-4">
                <ScoreRing score={attempt.score} />
                <div className="flex min-w-0 flex-col items-start gap-1.5">
                    <Badge variant={passed ? 'accent' : 'neutral'}>
                        {passed ? 'Kerja bagus!' : 'Coba lagi nanti'}
                    </Badge>
                    <p className="text-sm text-muted-foreground">
                        {scoreSummary(props)}
                    </p>
                </div>
            </div>
            <dl className="flex flex-col gap-2 text-sm">
                {rows.map(([label, value]) => (
                    <div key={label} className="flex justify-between gap-3">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="font-semibold tabular-nums">{value}</dd>
                    </div>
                ))}
            </dl>
        </Card>
    );
}

function EditorialCard({ problem }: { problem: ReviewPageProps['problem'] }) {
    const [open, setOpen] = useState(false);
    const excerpt = editorialExcerpt(problem.editorialMd);

    return (
        <Card className="gap-3 p-5">
            <div className="flex items-center justify-between gap-3">
                <h2 className="font-heading text-base font-bold">Pembahasan</h2>
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => setOpen(true)}
                >
                    <Maximize2 />
                    Buka
                </Button>
            </div>
            {excerpt && (
                <Markdown className="text-muted-foreground">{excerpt}</Markdown>
            )}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="flex max-h-[min(90dvh,56rem)] flex-col gap-0 p-0 max-sm:h-dvh max-sm:max-h-none max-sm:max-w-none max-sm:rounded-none sm:max-w-3xl">
                    <DialogHeader className="border-b px-6 py-4 pr-14">
                        <DialogTitle className="font-heading text-xl font-bold">
                            Pembahasan
                        </DialogTitle>
                        <DialogDescription>{problem.title}</DialogDescription>
                    </DialogHeader>
                    <div className="overflow-y-auto px-6 py-5">
                        <Markdown>{problem.editorialMd}</Markdown>
                        <div className="mt-6 flex flex-col gap-3">
                            <div className="flex items-center gap-2">
                                <h3 className="font-heading text-base font-bold">
                                    Reference solution
                                </h3>
                                <Badge variant="outline">
                                    <LanguageIcon
                                        language={
                                            problem.referenceSolution.language
                                        }
                                        size="sm"
                                        className="size-4 text-[8px]"
                                    />
                                    {
                                        languages[
                                            problem.referenceSolution.language
                                        ].label
                                    }
                                </Badge>
                            </div>
                            <CodeBlock
                                code={problem.referenceSolution.code}
                                language={problem.referenceSolution.language}
                            />
                        </div>
                        {problem.bruteForceSolution && (
                            <BruteForce solution={problem.bruteForceSolution} />
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </Card>
    );
}

/**
 * The slow, obviously correct solution the generator checked the reference
 * against: folded, since the reference is the answer and this is the step
 * before it.
 */
function BruteForce({
    solution,
}: {
    solution: NonNullable<ReviewPageProps['problem']['bruteForceSolution']>;
}) {
    const [open, setOpen] = useState(false);

    return (
        <div className="mt-6 flex flex-col gap-3">
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen(!open)}
                className="flex items-center gap-2 self-start text-left"
            >
                <ChevronDown
                    className={cn(
                        'size-4 transition-transform',
                        open && 'rotate-180',
                    )}
                    aria-hidden="true"
                />
                <span className="font-heading text-base font-bold">
                    Solusi naif (brute force)
                </span>
                <Badge variant="outline">
                    <LanguageIcon
                        language={solution.language}
                        size="sm"
                        className="size-4 text-[8px]"
                    />
                    {languages[solution.language].label}
                </Badge>
            </button>
            {open && (
                <>
                    <p className="text-sm text-muted-foreground">
                        Cara paling langsung: mencoba semua kemungkinan. Benar,
                        tapi terlalu lambat untuk batasan besar. Bandingkan
                        dengan solusi di atas untuk melihat ide yang membuatnya
                        cepat.
                    </p>
                    <CodeBlock
                        code={solution.code}
                        language={solution.language}
                    />
                </>
            )}
        </div>
    );
}

function VerdictBar({ submit }: { submit: Submit }) {
    return (
        <div className="flex flex-1 gap-1" aria-hidden="true">
            {submit.verdicts.map((verdict, i) => (
                <span
                    key={i}
                    className={cn(
                        'h-2 min-w-1 flex-1 rounded-full',
                        verdict === 'passed' ? 'bg-success' : 'bg-destructive',
                    )}
                />
            ))}
        </div>
    );
}

function HintMarker({ hint }: { hint: Hint }) {
    return (
        <Badge variant="warning" className="ml-9 self-start">
            <Lightbulb />
            Hint {hint.level} dibuka
        </Badge>
    );
}

function SubmitList({
    submits,
    hints,
    onOpen,
}: {
    submits: Submit[];
    hints: Hint[];
    onOpen: (submit: Submit) => void;
}) {
    /** Hints opened after `count` submits, shown before the next submit. */
    const hintsAfter = (count: number) =>
        hints.filter((hint) => hint.afterSubmits === count);

    return (
        <Card className="gap-3 p-5">
            <h2 className="font-heading text-base font-bold">Submit</h2>
            {submits.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Belum ada submit di attempt ini.
                </p>
            )}
            <div className="flex flex-col gap-1">
                {hintsAfter(0).map((hint) => (
                    <HintMarker key={hint.level} hint={hint} />
                ))}
                {submits.map((submit, index) => {
                    const passedAll = submit.passed === submit.total;

                    return (
                        <Fragment key={submit.number}>
                            <button
                                type="button"
                                onClick={() => onOpen(submit)}
                                className="-mx-2 flex items-center gap-3 rounded-md px-2 py-1.5 text-left outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                                aria-label={`Lihat kode submit #${submit.number}: ${submit.passed} dari ${submit.total} test lolos`}
                            >
                                <span className="w-6 shrink-0 font-mono text-xs text-muted-foreground">
                                    #{submit.number}
                                </span>
                                <VerdictBar submit={submit} />
                                {/* Same width either way, so every bar lines up. */}
                                <span className="flex w-14 shrink-0 justify-end">
                                    {passedAll ? (
                                        <Badge variant="success">Lolos</Badge>
                                    ) : (
                                        <span className="font-mono text-xs text-muted-foreground tabular-nums">
                                            {submit.passed}/{submit.total}
                                        </span>
                                    )}
                                </span>
                            </button>
                            {hintsAfter(index + 1).map((hint) => (
                                <HintMarker key={hint.level} hint={hint} />
                            ))}
                        </Fragment>
                    );
                })}
            </div>
            {submits.length > 0 && (
                <p className="text-xs text-muted-foreground">
                    Ketuk satu submit untuk melihat kodenya.
                </p>
            )}
        </Card>
    );
}

function CodeBlock({ code, language }: { code: string; language: LanguageId }) {
    const lines = useMemo(
        () => highlightLines(code.replace(/\n$/, ''), language),
        [code, language],
    );

    return (
        <pre className="overflow-x-auto rounded-lg bg-ink py-3 font-mono text-[13px] leading-relaxed text-cream">
            <code className="table min-w-full">
                {lines.map((tokens, i) => (
                    <span key={i} className="table-row">
                        <span className="table-cell w-10 pr-4 pl-3 text-right text-cream/35 select-none">
                            {i + 1}
                        </span>
                        <span className="table-cell pr-4 whitespace-pre">
                            {tokens.length === 0
                                ? ' '
                                : tokens.map((token, j) => (
                                      <span
                                          key={j}
                                          className={
                                              token.className || undefined
                                          }
                                      >
                                          {token.text}
                                      </span>
                                  ))}
                        </span>
                    </span>
                ))}
            </code>
        </pre>
    );
}

function SubmitDialog({
    submit,
    onClose,
}: {
    submit: Submit | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={submit !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {submit && (
                <DialogContent className="flex max-h-[min(90dvh,56rem)] flex-col gap-0 p-0 max-sm:h-dvh max-sm:max-h-none max-sm:max-w-none max-sm:rounded-none sm:max-w-3xl">
                    <DialogHeader className="border-b px-6 py-4 pr-14">
                        <DialogTitle className="font-heading text-xl font-bold">
                            Submit #{submit.number}
                        </DialogTitle>
                        <DialogDescription className="flex flex-wrap items-center gap-2">
                            <span className="inline-flex items-center gap-1.5">
                                <LanguageIcon
                                    language={submit.language}
                                    size="sm"
                                />
                                {languages[submit.language].label}
                            </span>
                            <span aria-hidden="true">·</span>
                            <span>
                                {submit.passed} dari {submit.total} test lolos
                            </span>
                            {submit.createdAt && (
                                <>
                                    <span aria-hidden="true">·</span>
                                    <span>{formatTime(submit.createdAt)}</span>
                                </>
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="flex flex-col gap-4 overflow-y-auto px-6 py-5">
                        <CodeBlock
                            code={submit.code}
                            language={submit.language}
                        />
                        {submit.firstFailure && (
                            <TestDetail
                                test={submit.firstFailure}
                                title={`Test #${submit.firstFailure.position} belum lolos`}
                            />
                        )}
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}

/** Stand-in for the AI review chat (F-13, F-14, F-19), which comes later. */
function AiReviewPlaceholder() {
    return (
        <Card className="items-start gap-3 p-5">
            <h2 className="font-heading text-base font-bold">Review AI</h2>
            <div className="flex w-full flex-col items-center gap-2 rounded-lg border border-dashed px-6 py-10 text-center">
                <Sparkles className="size-6 text-primary" aria-hidden="true" />
                <p className="font-semibold">Review AI segera hadir</p>
                <p className="max-w-sm text-sm text-muted-foreground">
                    Nanti di sini AI menjelaskan apa yang terjadi di attempt
                    ini, dan kamu bisa bertanya tentang kodemu.
                </p>
            </div>
        </Card>
    );
}

function RetryButton({
    problemId,
    runningAttemptUrl,
}: {
    problemId: number;
    runningAttemptUrl: string | null;
}) {
    const [starting, setStarting] = useState(false);

    if (runningAttemptUrl) {
        // Only one attempt may run at a time (F-17).
        return (
            <Button asChild className="max-sm:flex-1">
                <Link href={runningAttemptUrl}>Lanjutkan attempt berjalan</Link>
            </Button>
        );
    }

    return (
        <Button
            className="max-sm:flex-1"
            disabled={starting}
            onClick={() =>
                router.post(
                    app.attempts.store(problemId).url,
                    {},
                    {
                        onStart: () => setStarting(true),
                        onFinish: () => setStarting(false),
                    },
                )
            }
        >
            {starting && <Spinner />}
            Ulangi soal
        </Button>
    );
}

/** Review of a finished attempt (F-12 without AI yet, Figma 05 / M7). */
export function ReviewPage(props: ReviewPageProps) {
    const { problem, attempt, submits, hints, runningAttemptUrl } = props;
    const [openSubmit, setOpenSubmit] = useState<Submit | null>(null);

    return (
        <div className="flex w-full flex-col gap-5">
            <header className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div className="flex min-w-0 flex-col gap-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h1 className="font-heading text-2xl font-bold">
                            {problem.title}
                        </h1>
                        <Badge variant="accent">Attempt {attempt.number}</Badge>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {attempt.status === 'passed'
                            ? 'Selesai, semua test lolos'
                            : 'Selesai, menyerah'}
                        {problem.generationUrl && (
                            <>
                                {' · '}
                                <Link
                                    href={problem.generationUrl}
                                    className="underline-offset-4 hover:text-foreground hover:underline"
                                >
                                    Lihat proses pembuatan
                                </Link>
                            </>
                        )}
                    </p>
                </div>
                <div className="flex gap-2">
                    <Button asChild variant="outline" className="max-sm:flex-1">
                        <Link href={app.problems.index()}>
                            Kembali ke Soal Saya
                        </Link>
                    </Button>
                    <RetryButton
                        problemId={problem.id}
                        runningAttemptUrl={runningAttemptUrl}
                    />
                </div>
            </header>

            <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <div className="flex flex-col gap-5">
                    <ScoreCard {...props} />
                    <EditorialCard problem={problem} />
                    <SubmitList
                        submits={submits}
                        hints={hints}
                        onOpen={setOpenSubmit}
                    />
                </div>
                <AiReviewPlaceholder />
            </div>

            <SubmitDialog
                submit={openSubmit}
                onClose={() => setOpenSubmit(null)}
            />
        </div>
    );
}
