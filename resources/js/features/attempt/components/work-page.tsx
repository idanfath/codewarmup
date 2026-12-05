import type { EditorView } from '@codemirror/view';
import { router } from '@inertiajs/react';
import {
    ChevronDown,
    ChevronUp,
    Flag,
    Laptop,
    Lightbulb,
    MoreVertical,
    Play,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import toast from 'react-hot-toast';

import { LanguageIcon } from '@/components/brand/language-icon';
import { languages } from '@/components/brand/languages';
import type { LanguageId } from '@/components/brand/languages';
import { MobilePageBar } from '@/components/layout/mobile-page-bar';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerHeader,
    DrawerTitle,
} from '@/components/ui/drawer';
import { Spinner } from '@/components/ui/spinner';
import { CodeEditor } from '@/features/editor/components/code-editor';
import { RunOutput } from '@/features/editor/components/run-output';
import { StdinField } from '@/features/editor/components/stdin-field';
import { SymbolBar } from '@/features/editor/components/symbol-bar';
import { useRunCode } from '@/features/editor/hooks/use-run-code';
import { useConfirm } from '@/hooks/use-confirm';
import { useMediaQuery } from '@/hooks/use-media-query';
import { useVisualViewport } from '@/hooks/use-visual-viewport';
import { cn } from '@/lib/utils';
import app from '@/routes/app';
import attempts from '@/routes/app/attempts';

import { useAttemptCode } from '../hooks/use-attempt-code';
import type { SaveState } from '../hooks/use-attempt-code';
import { useSampleRun } from '../hooks/use-sample-run';
import type { WorkPageProps } from '../types';
import { SampleResults } from './sample-results';
import { StatementPanel } from './statement-panel';
import { SubmitResult } from './submit-result';

/** Score cost of hint 1, 2, 3 (App\Services\Scoring\ScoreCalculator). */
const HINT_COSTS = [5, 10, 15];
const NOTICE_KEY = 'codewarmup:laptop-notice-dismissed';
const FONT_SIZE = 14;

function saveLabel(state: SaveState): string {
    return state === 'pending'
        ? 'Menyimpan…'
        : state === 'error'
          ? 'Draf gagal disimpan'
          : 'Draf tersimpan';
}

function indentFor(language: LanguageId): string {
    return language === 'go' ? '\t' : language === 'javascript' ? '  ' : '    ';
}

function readNoticeDismissed(): boolean {
    try {
        return window.localStorage.getItem(NOTICE_KEY) === '1';
    } catch {
        return false;
    }
}

const PANEL_KEY = 'codewarmup:result-panel-collapsed';

/** The desktop result panel can be shrunk to its tabs to give the editor room. */
function readPanelCollapsed(): boolean {
    try {
        return window.localStorage.getItem(PANEL_KEY) === '1';
    } catch {
        return false;
    }
}

function writePanelCollapsed(collapsed: boolean): void {
    try {
        window.localStorage.setItem(PANEL_KEY, collapsed ? '1' : '0');
    } catch {
        // Private mode: the choice just isn't remembered.
    }
}

/**
 * The problem page of a running attempt (SRS F-06–F-09, F-25; Figma 04 and
 * M1–M4): statement, editor, Jalankan on the samples, Submit on every test,
 * hints, Menyerah and Input sendiri.
 */
export function WorkPage({ problem, attempt, lastSubmit }: WorkPageProps) {
    const language = problem.language;
    const code = useAttemptCode(
        attempt.id,
        language,
        problem.starterCode,
        attempt.drafts,
    );
    const samples = useSampleRun(attempt.id);
    const ownRun = useRunCode();
    const [stdin, setStdin] = useState(problem.samples[0]?.input ?? '');
    const [submitting, setSubmitting] = useState(false);
    const [shown, setShown] = useState<'samples' | 'submit'>('submit');
    const [panel, setPanelState] = useState<'result' | 'own'>('result');
    const [panelCollapsed, setPanelCollapsedState] =
        useState(readPanelCollapsed);
    const setPanelCollapsed = (collapsed: boolean) => {
        setPanelCollapsedState(collapsed);
        writePanelCollapsed(collapsed);
    };
    // Showing a tab (or a new result) always opens the panel again.
    const setPanel = (next: 'result' | 'own') => {
        setPanelState(next);
        setPanelCollapsed(false);
    };
    const [mobileTab, setMobileTab] = useState<'statement' | 'code' | 'result'>(
        'statement',
    );
    const [menu, setMenu] = useState<'closed' | 'main'>('closed');
    const [noticeDismissed, setNoticeDismissed] = useState(readNoticeDismissed);
    const [view, setView] = useState<EditorView | null>(null);
    const [confirm, confirmDialog] = useConfirm();
    const isDesktop = useMediaQuery('(min-width: 768px)');
    const viewport = useVisualViewport();

    const hintsOpened = attempt.hints.length;
    const nextHint = hintsOpened < problem.hintCount ? hintsOpened + 1 : null;
    const busy = submitting || samples.running;

    const runSamples = () => {
        setShown('samples');
        setPanel('result');
        setMobileTab('result');
        void samples.run(language, code.code);
    };

    const submit = () => {
        router.post(
            attempts.submit.url(attempt.id),
            { language, code: code.code },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    setSubmitting(true);
                    setShown('submit');
                    setPanel('result');
                    setMobileTab('result');
                },
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ?? 'Submit gagal. Coba lagi.',
                        { position: 'top-center' },
                    ),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const runOwnInput = () => {
        setPanel('own');
        void ownRun.run(language, code.code, stdin);
    };

    // The hint just opened, until the ring animation has played.
    const [openedHint, setOpenedHint] = useState<number | null>(null);

    useEffect(() => {
        if (openedHint === null) {
            return;
        }

        const timer = window.setTimeout(() => setOpenedHint(null), 2600);

        return () => window.clearTimeout(timer);
    }, [openedHint]);

    const askHint = () => {
        setMenu('closed');

        if (nextHint === null) {
            return;
        }

        const level = nextHint;

        confirm({
            title: `Buka hint ${nextHint}?`,
            description: `Skor attempt ini berkurang ${HINT_COSTS[nextHint - 1]} poin. Hint dibuka berurutan dan tetap terbuka.`,
            confirmLabel: `Buka hint ${nextHint}`,
            cancelLabel: 'Batal',
            onConfirm: () =>
                new Promise<void>((resolve) => {
                    router.post(
                        attempts.hints.store.url(attempt.id),
                        {},
                        {
                            preserveScroll: true,
                            preserveState: true,
                            onSuccess: () => {
                                setMobileTab('statement');
                                setOpenedHint(level);
                            },
                            onFinish: () => resolve(),
                        },
                    );
                }),
        });
    };

    const askGiveUp = () => {
        setMenu('closed');
        confirm({
            title: 'Menyerah?',
            description:
                'Attempt ini selesai dan pembahasan dibuka. Skornya dihitung dari submit terbaikmu, dan kode tidak bisa dikirim lagi.',
            confirmLabel: 'Menyerah',
            cancelLabel: 'Lanjut mengerjakan',
            destructive: true,
            onConfirm: () =>
                new Promise<void>((resolve) => {
                    router.post(
                        attempts.giveUp.url(attempt.id),
                        {},
                        { onFinish: () => resolve() },
                    );
                }),
        });
    };

    const dismissNotice = () => {
        setNoticeDismissed(true);

        try {
            window.localStorage.setItem(NOTICE_KEY, '1');
        } catch {
            // Not kept; it shows again next time.
        }
    };

    const editor = (
        <CodeEditor
            value={code.code}
            onChange={code.setCode}
            language={language}
            fontSize={FONT_SIZE}
            onRun={runSamples}
            onReady={setView}
        />
    );

    const resultContent =
        shown === 'samples' && samples.state.kind !== 'idle' ? (
            <SampleResults state={samples.state} />
        ) : submitting ? (
            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                <Spinner /> Menilai di semua test…
            </p>
        ) : lastSubmit ? (
            <SubmitResult submit={lastSubmit} showBar={!isDesktop} />
        ) : (
            <p className="text-sm text-muted-foreground">
                Jalankan untuk mencoba contoh, atau Submit untuk dinilai di
                semua test.
            </p>
        );

    const ownInput = (
        <div className="grid gap-4 lg:grid-cols-2">
            <div className="flex flex-col gap-2">
                <StdinField value={stdin} onChange={setStdin} />
                <Button
                    variant="outline"
                    onClick={runOwnInput}
                    disabled={ownRun.running}
                    className="self-start"
                >
                    {ownRun.running ? <Spinner /> : <Play aria-hidden="true" />}
                    Jalankan input ini
                </Button>
            </div>
            <div className="flex min-w-0 flex-col gap-1.5">
                <span className="text-xs font-semibold text-muted-foreground">
                    Output
                </span>
                <RunOutput state={ownRun.state} />
            </div>
        </div>
    );

    if (isDesktop) {
        return (
            // From lg the page is one viewport tall (main has py-6 = 3rem):
            // only the statement and the result panel scroll, not the page.
            <div className="grid gap-6 lg:h-[calc(100dvh-3rem)] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
                <div className="min-w-0 scrollbar-subtle lg:h-full lg:overflow-y-auto lg:pr-3">
                    <StatementPanel
                        problem={problem}
                        hints={attempt.hints}
                        highlightHint={openedHint}
                    />
                </div>

                <div className="flex min-w-0 flex-col gap-4 lg:h-full lg:min-h-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <LockedLanguage language={language} />
                        <Button
                            variant="outline"
                            onClick={askHint}
                            disabled={nextHint === null}
                        >
                            <Lightbulb aria-hidden="true" />
                            Hint ({hintsOpened}/{problem.hintCount})
                        </Button>
                        <span
                            className="h-6 w-px bg-border"
                            aria-hidden="true"
                        />
                        <Button
                            variant="ghost"
                            onClick={askGiveUp}
                            className="text-destructive hover:text-destructive"
                        >
                            <Flag aria-hidden="true" />
                            Menyerah
                        </Button>
                        <div className="ml-auto flex items-center gap-2">
                            <span
                                className="hidden text-xs text-muted-foreground 2xl:inline"
                                aria-live="polite"
                            >
                                {saveLabel(code.saveState)}
                            </span>
                            <Button
                                variant="outline"
                                onClick={runSamples}
                                disabled={busy}
                            >
                                {samples.running && <Spinner />}
                                Jalankan
                            </Button>
                            <Button onClick={submit} disabled={busy}>
                                {submitting && <Spinner />}
                                Submit
                            </Button>
                        </div>
                    </div>

                    <div className="h-[min(60vh,600px)] min-h-80 overflow-hidden rounded-2xl bg-editor py-1 lg:h-auto lg:min-h-56 lg:flex-1">
                        {editor}
                    </div>

                    <Card
                        className={cn(
                            'gap-4 p-5 lg:max-h-[45%] lg:min-h-0 lg:shrink-0',
                            panelCollapsed && 'gap-0 py-3',
                        )}
                    >
                        <div
                            role="tablist"
                            aria-label="Hasil"
                            className={cn(
                                'flex items-end gap-1',
                                !panelCollapsed && 'border-b',
                            )}
                        >
                            {(
                                [
                                    ['result', 'Hasil'],
                                    ['own', 'Input sendiri'],
                                ] as const
                            ).map(([id, label]) => (
                                <button
                                    key={id}
                                    role="tab"
                                    type="button"
                                    aria-selected={panel === id}
                                    onClick={() => setPanel(id)}
                                    className={cn(
                                        'relative -mb-px px-3 pb-2.5 text-sm font-semibold text-muted-foreground outline-none focus-visible:text-foreground',
                                        panelCollapsed && 'pb-0',
                                        panel === id &&
                                            !panelCollapsed &&
                                            'text-foreground after:absolute after:inset-x-2 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary',
                                    )}
                                >
                                    {label}
                                </button>
                            ))}
                            <button
                                type="button"
                                onClick={() =>
                                    setPanelCollapsed(!panelCollapsed)
                                }
                                aria-expanded={!panelCollapsed}
                                title={
                                    panelCollapsed
                                        ? 'Tampilkan panel'
                                        : 'Kecilkan panel'
                                }
                                className={cn(
                                    'ml-auto grid size-7 place-items-center rounded-md text-muted-foreground outline-none hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
                                    !panelCollapsed && 'mb-1.5',
                                )}
                            >
                                {panelCollapsed ? (
                                    <ChevronUp
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                ) : (
                                    <ChevronDown
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                )}
                                <span className="sr-only">
                                    {panelCollapsed
                                        ? 'Tampilkan panel hasil'
                                        : 'Kecilkan panel hasil'}
                                </span>
                            </button>
                        </div>
                        {!panelCollapsed && (
                            <div className="min-h-0 scrollbar-subtle overflow-y-auto">
                                {panel === 'result' ? resultContent : ownInput}
                            </div>
                        )}
                    </Card>
                    {confirmDialog}
                </div>
            </div>
        );
    }

    const resultBadge = lastSubmit && shown === 'submit' && (
        <span
            className={cn(
                'rounded-full px-1.5 font-mono text-[11px]',
                lastSubmit.passed === lastSubmit.total
                    ? 'bg-success-soft text-success'
                    : 'bg-destructive-soft text-destructive',
            )}
        >
            {lastSubmit.passed}/{lastSubmit.total}
        </span>
    );

    return (
        <div
            className={cn(
                'flex flex-col bg-background',
                viewport ? 'fixed inset-x-0' : 'h-dvh',
            )}
            style={
                viewport
                    ? { top: viewport.top, height: viewport.height }
                    : undefined
            }
        >
            {!viewport?.keyboardOpen && (
                <>
                    <MobilePageBar
                        title={problem.title}
                        backHref={app.problems.index().url}
                        actions={
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Menu soal"
                                onClick={() => setMenu('main')}
                            >
                                <MoreVertical />
                            </Button>
                        }
                    />
                    <div
                        role="tablist"
                        aria-label="Bagian soal"
                        className="grid shrink-0 grid-cols-3 border-b bg-card"
                    >
                        {(
                            [
                                ['statement', 'Soal'],
                                ['code', 'Kode'],
                                ['result', 'Hasil'],
                            ] as const
                        ).map(([id, label]) => (
                            <button
                                key={id}
                                role="tab"
                                type="button"
                                aria-selected={mobileTab === id}
                                onClick={() => setMobileTab(id)}
                                className={cn(
                                    'relative flex h-12 items-center justify-center gap-1.5 text-sm font-semibold text-muted-foreground outline-none focus-visible:bg-muted',
                                    mobileTab === id &&
                                        'text-foreground after:absolute after:inset-x-4 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary',
                                )}
                            >
                                {label}
                                {id === 'result' &&
                                    (busy ? (
                                        <Spinner className="size-3.5" />
                                    ) : (
                                        resultBadge
                                    ))}
                            </button>
                        ))}
                    </div>
                </>
            )}

            {mobileTab === 'statement' && (
                <div className="min-h-0 flex-1 overflow-y-auto p-4">
                    {!noticeDismissed && (
                        <div className="mb-4 flex items-start gap-3 rounded-2xl bg-surface-warm p-3 text-sm">
                            <Laptop
                                className="mt-0.5 size-4 shrink-0 text-ember-text"
                                aria-hidden="true"
                            />
                            <p className="flex-1 text-muted-foreground">
                                Soal panjang lebih nyaman di laptop. Drafmu
                                tersimpan otomatis.
                            </p>
                            <button
                                type="button"
                                onClick={dismissNotice}
                                aria-label="Tutup pemberitahuan"
                                className="grid size-6 place-items-center rounded-sm text-muted-foreground hover:text-foreground"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                    )}
                    <StatementPanel
                        problem={problem}
                        hints={attempt.hints}
                        highlightHint={openedHint}
                    />
                </div>
            )}

            {mobileTab === 'code' && (
                <div className="flex min-h-0 flex-1 flex-col bg-editor">
                    <div className="flex shrink-0 items-center justify-between gap-2 px-3 py-2">
                        <LockedLanguage
                            language={language}
                            className="border-white/10 bg-white/5 text-[var(--code-text)]"
                        />
                        <span className="text-xs text-[var(--code-text)]/60">
                            {saveLabel(code.saveState)}
                        </span>
                    </div>
                    <div className="relative min-h-0 flex-1">{editor}</div>
                    <SymbolBar view={view} indent={indentFor(language)} />
                </div>
            )}

            {mobileTab === 'result' && (
                <div className="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-4">
                    <Card className="gap-3 p-4">{resultContent}</Card>
                    <Card className="gap-3 p-4">
                        <h2 className="font-heading text-base font-bold">
                            Input sendiri
                        </h2>
                        {ownInput}
                    </Card>
                    <Button
                        variant="outline"
                        onClick={() => setMobileTab('code')}
                    >
                        Kembali ke kode
                    </Button>
                </div>
            )}

            {!viewport?.keyboardOpen && (
                <div className="grid shrink-0 grid-cols-2 gap-2 border-t bg-card p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
                    <Button
                        variant="outline"
                        onClick={runSamples}
                        disabled={busy}
                    >
                        {samples.running && <Spinner />}
                        Jalankan
                    </Button>
                    <Button onClick={submit} disabled={busy}>
                        {submitting && <Spinner />}
                        Submit
                    </Button>
                </div>
            )}

            <Drawer
                open={menu !== 'closed'}
                onOpenChange={(open) => !open && setMenu('closed')}
            >
                <DrawerContent>
                    <DrawerHeader className="sr-only">
                        <DrawerTitle>Menu soal</DrawerTitle>
                        <DrawerDescription>
                            Hint dan menyerah.
                        </DrawerDescription>
                    </DrawerHeader>
                    <div className="flex flex-col gap-1 p-2 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                        <MenuRow
                            icon={<Lightbulb />}
                            title="Buka hint"
                            detail={
                                nextHint === null
                                    ? 'Semua hint sudah dibuka'
                                    : `${hintsOpened} dari ${problem.hintCount} sudah dibuka, berikutnya hint ${nextHint} (−${HINT_COSTS[nextHint - 1]} poin)`
                            }
                            disabled={nextHint === null}
                            onClick={askHint}
                        />
                        <div className="mx-3 my-1 h-px bg-border" />
                        <MenuRow
                            icon={<Flag />}
                            title="Menyerah"
                            detail="Attempt selesai dan pembahasan dibuka"
                            destructive
                            onClick={askGiveUp}
                        />
                    </div>
                </DrawerContent>
            </Drawer>
            {confirmDialog}
        </div>
    );
}

/** The problem's language: each problem is solved in its own language only. */
function LockedLanguage({
    language,
    className,
}: {
    language: LanguageId;
    className?: string;
}) {
    return (
        <span
            title={`Soal ini dikerjakan dalam ${languages[language].label}`}
            className={cn(
                'inline-flex h-9 items-center gap-2 rounded-md border px-3 text-sm font-medium',
                className,
            )}
        >
            <LanguageIcon language={language} size="sm" />
            {languages[language].label}
        </span>
    );
}

function MenuRow({
    icon,
    title,
    detail,
    destructive,
    disabled,
    onClick,
}: {
    icon: React.ReactNode;
    title: string;
    detail: string;
    destructive?: boolean;
    disabled?: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            className="flex items-center gap-4 rounded-md px-3 py-3 text-left outline-none hover:bg-muted focus-visible:bg-muted disabled:opacity-50"
        >
            <span
                className={cn(
                    'grid size-10 shrink-0 place-items-center rounded-md [&_svg]:size-5',
                    destructive
                        ? 'bg-destructive-soft text-destructive'
                        : 'bg-surface-warm text-ember-text',
                )}
                aria-hidden="true"
            >
                {icon}
            </span>
            <span className="flex flex-col">
                <span
                    className={cn(
                        'font-semibold',
                        destructive && 'text-destructive',
                    )}
                >
                    {title}
                </span>
                <span className="text-sm text-muted-foreground">{detail}</span>
            </span>
        </button>
    );
}
