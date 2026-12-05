import { router, usePage, usePoll } from '@inertiajs/react';
import katex from 'katex';
import {
    ArrowUp,
    Ban,
    Brain,
    ChevronDown,
    Clock,
    FileText,
    Globe,
    History,
    Mic,
    RotateCcw,
    Sparkles,
    Square,
    Terminal,
    TriangleAlert,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';

import { WebSearchBadge } from '@/components/brand/web-search-badge';
import { Markdown } from '@/components/markdown';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { useVoiceRecorder } from '@/features/dashboard/hooks/use-voice-recorder';
import { cn } from '@/lib/utils';
import app from '@/routes/app';

import { fileLinkTarget, parseReview } from '../lib/review-references';
import type { ReferenceTargets } from '../lib/review-references';
import type {
    ReviewActivity,
    ReviewMessage,
    ReviewNotice,
    ReviewPageProps,
} from '../types';
import { MaterialViewer } from './material-viewer';
import { DiffCard, FileCard, FixCard, SnapCard } from './review-cards';

const POLL_MS = 700;
const MAX_QUESTION = 2000;

type ChatProps = Pick<
    ReviewPageProps,
    'attempt' | 'submits' | 'materials' | 'chat'
>;

/**
 * Reveals streamed text a little at a time, so chunks that arrive with each
 * poll read as typing instead of jumps.
 */
function useSmoothText(target: string, streaming: boolean): string {
    const [shown, setShown] = useState(streaming ? 0 : target.length);
    const shownRef = useRef(shown);

    useEffect(() => {
        if (!streaming) {
            shownRef.current = target.length;

            return;
        }

        let frame = 0;
        let last = performance.now();

        const tick = (now: number) => {
            const remaining = target.length - shownRef.current;

            if (remaining > 0) {
                // Catch up within about one poll, never slower than 40 chars/s.
                const perSecond = Math.max(40, (remaining * 1000) / POLL_MS);
                const step = Math.max(
                    1,
                    Math.round((perSecond * (now - last)) / 1000),
                );
                shownRef.current = Math.min(
                    target.length,
                    shownRef.current + step,
                );
                setShown(shownRef.current);
            }

            last = now;
            frame = requestAnimationFrame(tick);
        };

        frame = requestAnimationFrame(tick);

        return () => cancelAnimationFrame(frame);
    }, [target, streaming]);

    return streaming ? target.slice(0, shown) : target;
}

/**
 * While a reply streams, a picture block (Mermaid, array, grid, bars, svg)
 * that is not closed yet would render as an error; it is held back until its
 * closing fence arrives.
 */
function withoutOpenDiagram(text: string): { text: string; drawing: boolean } {
    const start = text.search(
        /^[ \t]*```(?:mermaid|array|grid|bars|svg)[^\n]*$(?![\s\S]*^[ \t]*```[ \t]*$)/m,
    );

    return start === -1
        ? { text, drawing: false }
        : { text: text.slice(0, start), drawing: true };
}

function AssistantMessage({
    message,
    submits,
    materials,
    targets,
    onRetry,
    onOpenFile,
}: {
    message: ReviewMessage;
    submits: ChatProps['submits'];
    materials: ChatProps['materials'];
    targets: ReferenceTargets;
    onRetry: () => void;
    onOpenFile: (file: number, page: number) => void;
}) {
    const streaming = message.status === 'streaming';
    const smooth = useSmoothText(message.content, streaming);
    const { text, drawing } = useMemo(
        () =>
            streaming
                ? withoutOpenDiagram(smooth)
                : { text: smooth, drawing: false },
        [smooth, streaming],
    );
    const segments = useMemo(() => parseReview(text, targets), [text, targets]);

    if (message.status === 'failed') {
        return (
            <div className="flex flex-col items-start gap-2 rounded-lg border border-dashed px-4 py-3 text-sm">
                <p className="text-muted-foreground">
                    AI gagal menulis jawaban ini.
                </p>
                <Button size="sm" variant="outline" onClick={onRetry}>
                    <RotateCcw aria-hidden="true" />
                    Coba lagi
                </Button>
            </div>
        );
    }

    const renderFileLink = (href: string | undefined, label: ReactNode) => {
        const target = fileLinkTarget(href);

        if (!target) {
            return null;
        }

        return (
            <button
                type="button"
                onClick={() => onOpenFile(target.file, target.page)}
                className="inline-flex items-center gap-1 rounded-sm bg-surface-warm px-1.5 align-baseline text-[0.9em] font-semibold text-ember-text hover:underline"
            >
                <FileText className="size-3.5" aria-hidden="true" />
                {label}
            </button>
        );
    };

    if (streaming && text.trim() === '') {
        return (
            <div className="flex min-w-0 flex-col gap-2">
                <WaitingStatus thinking={message.thinking} />
                {message.thinking && (
                    <ThinkingTrace text={message.thinking} live />
                )}
                <ReplyActivity activity={message.activity} live />
                {message.notice && <Notice notice={message.notice} />}
            </div>
        );
    }

    return (
        <div className="min-w-0 text-sm">
            {message.thinking && <ThinkingToggle text={message.thinking} />}
            <ReplyActivity activity={message.activity} live={streaming} />
            {segments.map((segment, index) => {
                const submit = (number: number) =>
                    submits.find((s) => s.number === number)!;

                switch (segment.type) {
                    case 'text':
                        return (
                            <Markdown
                                key={index}
                                className="mt-3 first:mt-0"
                                renderLink={renderFileLink}
                            >
                                {segment.text}
                            </Markdown>
                        );
                    case 'snap':
                        return (
                            <SnapCard
                                key={index}
                                code={submit(segment.submit).code}
                                language={submit(segment.submit).language}
                                submit={segment.submit}
                                from={segment.from}
                                to={segment.to}
                            />
                        );
                    case 'diff':
                        return (
                            <DiffCard
                                key={index}
                                before={submit(segment.from).code}
                                after={submit(segment.to).code}
                                language={submit(segment.to).language}
                                from={segment.from}
                                to={segment.to}
                            />
                        );
                    case 'fix':
                        return (
                            <FixCard
                                key={index}
                                code={submit(segment.submit).code}
                                fix={segment.code}
                                language={submit(segment.submit).language}
                                submit={segment.submit}
                                from={segment.from}
                                to={segment.to}
                            />
                        );
                    case 'file':
                        return (
                            <FileCard
                                key={index}
                                material={materials.find(
                                    (m) => m.number === segment.file,
                                )!}
                                page={segment.page}
                                onOpen={() =>
                                    onOpenFile(segment.file, segment.page)
                                }
                            />
                        );
                }
            })}
            {drawing && (
                <p className="mt-3 flex items-center gap-2 text-xs text-muted-foreground">
                    <Spinner />
                    Menggambar diagram…
                </p>
            )}
            {streaming && !drawing && (
                <span
                    aria-hidden="true"
                    className="ml-0.5 inline-block h-4 w-1.5 animate-pulse rounded-xs bg-primary align-text-bottom"
                />
            )}
            {message.notice && <Notice notice={message.notice} />}
        </div>
    );
}

const activityIcons = {
    search: Globe,
    run: Terminal,
    read: History,
} as const;

/** What the AI did while writing: web searches, code runs and earlier attempts read, one line each. */
function ReplyActivity({
    activity,
    live,
}: {
    activity: ReviewActivity[];
    live: boolean;
}) {
    if (activity.length === 0) {
        return null;
    }

    return (
        <ul className="mb-3 flex flex-col gap-1 text-xs text-muted-foreground">
            {activity.map((entry, index) => {
                const Icon = activityIcons[entry.kind];
                const running =
                    live && entry.kind === 'run' && entry.tone === undefined;

                return (
                    <li key={index} className="flex items-center gap-1.5">
                        <Icon
                            className={cn(
                                'size-3.5 shrink-0',
                                entry.tone === 'ok' && 'text-success',
                                entry.tone === 'fail' && 'text-destructive',
                            )}
                            aria-hidden="true"
                        />
                        <span className={cn(running && 'shimmer')}>
                            {entry.text}
                        </span>
                    </li>
                );
            })}
        </ul>
    );
}

/** A warning the AI gave on a reply, or the closing of the chat. */
function Notice({ notice }: { notice: ReviewNotice }) {
    const closed = notice.type === 'closed';

    return (
        <div
            role="note"
            className={cn(
                'mt-3 flex gap-2 rounded-lg border px-3 py-2.5 text-xs',
                closed
                    ? 'border-destructive/40 bg-destructive/5 text-destructive'
                    : 'border-warning/40 bg-warning/10 text-foreground',
            )}
        >
            {closed ? (
                <Ban className="mt-px size-4 shrink-0" aria-hidden="true" />
            ) : (
                <TriangleAlert
                    className="mt-px size-4 shrink-0 text-warning"
                    aria-hidden="true"
                />
            )}
            <p>
                <span className="font-semibold">
                    {closed
                        ? 'Chat ditutup. '
                        : `Peringatan ${notice.number} dari 2. `}
                </span>
                {notice.reason}
            </p>
        </div>
    );
}

/**
 * Status while the reply has no text yet: the title of the model's newest
 * thought summary (they open with a bold heading), shimmering.
 */
function WaitingStatus({ thinking }: { thinking: string | null }) {
    const titles = [...(thinking ?? '').matchAll(/\*\*(.+?)\*\*/g)];
    const line = titles.at(-1)?.[1] ?? 'AI sedang membaca attempt-mu…';

    return (
        <p
            className="flex items-center gap-2 text-sm text-muted-foreground"
            aria-live="polite"
        >
            <Sparkles className="size-4 shrink-0 shimmer" aria-hidden="true" />
            <span key={line} className="shimmer animate-in fade-in">
                {line}
            </span>
        </p>
    );
}

/**
 * The model's thought summaries. Live while it thinks: a short window that
 * follows the newest line; afterwards the full text behind a toggle.
 */
function ThinkingTrace({
    text,
    live = false,
}: {
    text: string;
    live?: boolean;
}) {
    const box = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (live && box.current) {
            box.current.scrollTop = box.current.scrollHeight;
        }
    }, [text, live]);

    return (
        <div
            ref={box}
            className={cn(
                'mt-2 border-l-2 pl-3 text-xs text-muted-foreground [&_strong]:text-foreground/80',
                live && 'max-h-40 scrollbar-subtle overflow-y-auto',
            )}
        >
            <Markdown className="text-xs [&_p]:mt-1.5">{text}</Markdown>
        </div>
    );
}

/** The finished reply's thinking, folded above the answer. */
function ThinkingToggle({ text }: { text: string }) {
    const [open, setOpen] = useState(false);

    return (
        <div className="mb-3">
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen(!open)}
                className="flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
            >
                <Brain className="size-3.5" aria-hidden="true" />
                Proses berpikir
                <ChevronDown
                    className={cn(
                        'size-3.5 transition-transform',
                        open && 'rotate-180',
                    )}
                    aria-hidden="true"
                />
            </button>
            {open && <ThinkingTrace text={text} />}
        </div>
    );
}

/** Plain text with `inline code` and $math$, for chips and the user's bubbles. */
function InlineText({ text }: { text: string }) {
    return text.split(/(`[^`\n]+`|\$[^$\n]+\$)/).map((part, index) => {
        if (index % 2 === 0) {
            return part;
        }

        if (part.startsWith('`')) {
            return (
                <code key={index} className="font-mono text-[0.95em]">
                    {part.slice(1, -1)}
                </code>
            );
        }

        return (
            <span
                key={index}
                dangerouslySetInnerHTML={{
                    __html: katex.renderToString(part.slice(1, -1), {
                        throwOnError: false,
                    }),
                }}
            />
        );
    });
}

/** "14.30" in the viewer's own clock. */
const clockTime = (iso: string): string =>
    new Date(iso).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });

/** AI review chat of a finished attempt (F-13, F-14, F-19; Figma 05 / M7). */
export function ReviewChat({ attempt, submits, materials, chat }: ChatProps) {
    const { voiceInput } = usePage<{ voiceInput?: boolean }>().props;
    const [question, setQuestion] = useState('');
    const [webSearch, setWebSearch] = useState(true);
    // The id of the reply whose suggestions the user closed; the next reply shows new ones.
    const [hiddenSuggestions, setHiddenSuggestions] = useState<number | null>(
        null,
    );
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const listRef = useRef<HTMLDivElement>(null);
    const [viewing, setViewing] = useState<{
        file: number;
        page: number;
    } | null>(null);

    const last = chat.messages.at(-1);
    const busy = chat.busy || sending || last?.status === 'streaming';
    const { quota } = chat;
    const outOfQuestions = !quota.unlimited && quota.left === 0;
    const suggestions =
        last?.role === 'assistant' &&
        last.status === 'done' &&
        last.id !== hiddenSuggestions &&
        !chat.closed &&
        !outOfQuestions
            ? last.suggestions
            : [];

    const targets = useMemo<ReferenceTargets>(
        () => ({
            submitLines: new Map(
                submits.map((s) => [
                    s.number,
                    s.code.replace(/\n+$/, '').split('\n').length,
                ]),
            ),
            filePages: new Map(materials.map((m) => [m.number, m.pageCount])),
        }),
        [submits, materials],
    );

    // Replies are written by the queue worker; the page asks for them while one runs.
    const { start, stop } = usePoll(
        POLL_MS,
        { only: ['chat'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (chat.busy) {
            start();
        }

        return stop;
    }, [chat.busy, start, stop]);

    // Once the oldest question leaves the window, the input opens again by itself.
    useEffect(() => {
        if (!quota.nextAt) {
            return;
        }

        const wait = new Date(quota.nextAt).getTime() - Date.now() + 1000;
        const timer = window.setTimeout(
            () => router.reload({ only: ['chat'] }),
            Math.max(wait, 1000),
        );

        return () => window.clearTimeout(timer);
    }, [quota.nextAt]);

    // Follow the newest text, unless the user scrolled up to read.
    const lastLength = last?.content.length ?? 0;
    useEffect(() => {
        const list = listRef.current;

        if (!list) {
            return;
        }

        const nearBottom =
            list.scrollHeight - list.scrollTop - list.clientHeight < 160;

        if (nearBottom) {
            list.scrollTop = list.scrollHeight;
        }
    }, [chat.messages.length, lastLength]);

    const send = (text: string) => {
        const trimmed = text.trim();

        if (trimmed === '' || busy || outOfQuestions) {
            return;
        }

        router.post(
            app.attempts.review.store.url(attempt.id),
            { question: trimmed, web_search: webSearch },
            {
                only: ['chat'],
                preserveScroll: true,
                onStart: () => {
                    setSending(true);
                    setError(null);
                },
                onSuccess: () => setQuestion(''),
                onError: (errors) => setError(errors.question ?? null),
                onFinish: () => setSending(false),
            },
        );
    };

    const retry = () =>
        router.post(
            app.attempts.review.retry.url(attempt.id),
            {},
            {
                only: ['chat'],
                preserveScroll: true,
                onError: (errors) => setError(errors.question ?? null),
            },
        );

    const voice = useVoiceRecorder((text) =>
        setQuestion((current) =>
            `${current.trimEnd()} ${text}`.trim().slice(0, MAX_QUESTION),
        ),
    );

    return (
        <Card className="gap-0 overflow-hidden p-0 lg:sticky lg:top-4 lg:max-h-[calc(100dvh-2rem)]">
            <header className="flex items-center gap-2 border-b px-5 py-3.5">
                <Sparkles className="size-4 text-primary" aria-hidden="true" />
                <h2 className="font-heading text-base font-bold">Review AI</h2>
            </header>

            <div
                ref={listRef}
                className="flex flex-col gap-5 overflow-y-auto px-5 py-4 lg:min-h-80 lg:flex-1"
                aria-live="polite"
            >
                {chat.messages.length === 0 && (
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Spinner />
                        Menyiapkan review…
                    </p>
                )}
                {chat.messages.map((message) =>
                    message.role === 'user' ? (
                        <p
                            key={message.id}
                            className="max-w-[85%] self-end rounded-2xl rounded-br-sm bg-primary px-3.5 py-2 text-sm whitespace-pre-wrap text-primary-foreground"
                        >
                            <InlineText text={message.content} />
                        </p>
                    ) : (
                        <AssistantMessage
                            key={message.id}
                            message={message}
                            submits={submits}
                            materials={materials}
                            targets={targets}
                            onRetry={retry}
                            onOpenFile={(file, page) =>
                                setViewing({ file, page })
                            }
                        />
                    ),
                )}
            </div>

            <div className="flex shrink-0 flex-col gap-3 border-t bg-card px-5 py-4">
                {suggestions.length > 0 && (
                    <div className="flex flex-col gap-2">
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-xs font-semibold text-muted-foreground">
                                Pertanyaan lanjutan
                            </p>
                            <button
                                type="button"
                                aria-label="Tutup saran pertanyaan"
                                onClick={() =>
                                    setHiddenSuggestions(last?.id ?? null)
                                }
                                className="-m-1 rounded-sm p-1 text-muted-foreground transition-colors hover:text-foreground"
                            >
                                <X className="size-3.5" aria-hidden="true" />
                            </button>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {suggestions.map((suggestion) => (
                                <button
                                    key={suggestion}
                                    type="button"
                                    disabled={busy}
                                    onClick={() => send(suggestion)}
                                    className="rounded-full border px-3 py-1.5 text-left text-xs transition-colors hover:border-primary hover:bg-primary/5 disabled:opacity-50"
                                >
                                    <InlineText text={suggestion} />
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {chat.closed ? (
                    <p className="flex items-start gap-2 rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2.5 text-sm text-destructive">
                        <Ban
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>
                            <span className="font-semibold">
                                Chat ini ditutup oleh AI.{' '}
                            </span>
                            {chat.closed.reason}
                        </span>
                    </p>
                ) : outOfQuestions ? (
                    <p className="flex items-start gap-2 rounded-lg border border-warning/50 bg-warning-soft px-3 py-2.5 text-sm">
                        <Clock
                            className="mt-0.5 size-4 shrink-0 text-warning"
                            aria-hidden="true"
                        />
                        <span>
                            <span className="font-semibold">
                                Batas {quota.limit} pertanyaan per{' '}
                                {quota.windowHours} jam tercapai.{' '}
                            </span>
                            {quota.nextAt
                                ? `Kamu bisa bertanya lagi pukul ${clockTime(quota.nextAt)}.`
                                : 'Coba lagi nanti.'}
                        </span>
                    </p>
                ) : (
                    <form
                        className="flex items-end gap-2 rounded-lg border bg-background p-2 transition-colors focus-within:border-primary focus-within:ring-3 focus-within:ring-primary/20"
                        onSubmit={(event) => {
                            event.preventDefault();
                            send(question);
                        }}
                    >
                        <textarea
                            value={question}
                            maxLength={MAX_QUESTION}
                            rows={1}
                            placeholder="Tanya tentang attempt ini…"
                            aria-label="Tanya tentang attempt ini"
                            onChange={(event) =>
                                setQuestion(event.target.value)
                            }
                            onKeyDown={(event) => {
                                if (
                                    event.key === 'Enter' &&
                                    !event.shiftKey &&
                                    !event.nativeEvent.isComposing
                                ) {
                                    event.preventDefault();
                                    send(question);
                                }
                            }}
                            className="field-sizing-content max-h-40 min-h-9 flex-1 resize-none bg-transparent px-2 py-1.5 text-sm outline-none placeholder:text-muted-foreground"
                        />
                        {voiceInput && (
                            <Button
                                type="button"
                                variant={
                                    voice.state === 'recording'
                                        ? 'default'
                                        : 'ghost'
                                }
                                size="icon-sm"
                                className="rounded-full"
                                aria-label={
                                    voice.state === 'recording'
                                        ? 'Selesai merekam'
                                        : 'Tanya dengan suara'
                                }
                                disabled={voice.state === 'transcribing'}
                                onClick={
                                    voice.state === 'recording'
                                        ? voice.stop
                                        : voice.start
                                }
                            >
                                {voice.state === 'transcribing' ? (
                                    <Spinner />
                                ) : voice.state === 'recording' ? (
                                    <Square aria-hidden="true" />
                                ) : (
                                    <Mic aria-hidden="true" />
                                )}
                            </Button>
                        )}
                        <Button
                            type="submit"
                            size="sm"
                            disabled={busy || question.trim() === ''}
                            className={cn('shrink-0')}
                        >
                            {sending ? (
                                <Spinner />
                            ) : (
                                <ArrowUp aria-hidden="true" />
                            )}
                            Kirim
                        </Button>
                    </form>
                )}
                {!chat.closed && !outOfQuestions && (
                    <div className="-mt-1 flex flex-wrap items-center justify-between gap-2">
                        <WebSearchBadge
                            on={webSearch}
                            onChange={setWebSearch}
                        />
                        {!quota.unlimited && quota.left <= quota.warnFrom && (
                            <p className="text-xs text-warning">
                                Sisa {quota.left} pertanyaan dalam{' '}
                                {quota.windowHours} jam ini
                            </p>
                        )}
                    </div>
                )}
                {error && (
                    <p className="text-xs text-destructive" role="alert">
                        {error}
                    </p>
                )}
            </div>
            <MaterialViewer
                material={
                    materials.find((m) => m.number === viewing?.file) ?? null
                }
                page={viewing?.page ?? 1}
                onClose={() => setViewing(null)}
            />
        </Card>
    );
}
