import type { EditorView } from '@codemirror/view';
import { usePage } from '@inertiajs/react';
import { AArrowDown, AArrowUp, Play, RotateCcw } from 'lucide-react';
import { useState } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { MobilePageBar } from '@/components/layout/mobile-page-bar';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { useConfirm } from '@/hooks/use-confirm';
import { useMediaQuery } from '@/hooks/use-media-query';
import { useVisualViewport } from '@/hooks/use-visual-viewport';
import { cn } from '@/lib/utils';
import app from '@/routes/app';

import { FONT_SIZES, useEditorDraft } from '../hooks/use-editor-draft';
import { useRunCode } from '../hooks/use-run-code';
import { CodeEditor } from './code-editor';
import { LanguagePicker } from './language-picker';
import { RunOutput } from './run-output';
import { StdinField } from './stdin-field';
import { SymbolBar } from './symbol-bar';

const isMac =
    typeof navigator !== 'undefined' &&
    /Mac|iPhone|iPad/.test(navigator.platform);

function FontButtons({
    size,
    onChange,
    dark,
}: {
    size: number;
    onChange: (size: number) => void;
    dark?: boolean;
}) {
    const className = dark
        ? 'text-[var(--code-text)] hover:bg-white/10 hover:text-[var(--code-text)]'
        : undefined;

    return (
        <div className="flex items-center">
            <Button
                variant="ghost"
                size="icon-sm"
                aria-label="Perkecil teks kode"
                disabled={size <= FONT_SIZES.min}
                onClick={() => onChange(size - 1)}
                className={className}
            >
                <AArrowDown />
            </Button>
            <Button
                variant="ghost"
                size="icon-sm"
                aria-label="Perbesar teks kode"
                disabled={size >= FONT_SIZES.max}
                onClick={() => onChange(size + 1)}
                className={className}
            >
                <AArrowUp />
            </Button>
        </div>
    );
}

function RunButton({
    running,
    onClick,
    className,
    size,
}: {
    running: boolean;
    onClick: () => void;
    className?: string;
    size?: 'sm' | 'default' | 'lg';
}) {
    return (
        <Button
            onClick={onClick}
            disabled={running}
            size={size}
            className={className}
        >
            {running ? (
                <Spinner />
            ) : (
                <Play aria-hidden="true" className="fill-current" />
            )}
            Jalankan
        </Button>
    );
}

/**
 * Free-practice editor (SRS F-06, F-25): pick a language, write code, give it
 * your own stdin and run it. Not graded and nothing is stored on the server.
 */
export function EditorPage() {
    const defaultLanguage =
        usePage<{ default_language?: LanguageId }>().props.default_language ??
        'python';
    const draft = useEditorDraft(defaultLanguage);
    const { state, run, running } = useRunCode();
    const [view, setView] = useState<EditorView | null>(null);
    const [tab, setTab] = useState<'code' | 'result'>('code');
    const isDesktop = useMediaQuery('(min-width: 768px)');
    const viewport = useVisualViewport();
    const [confirm, confirmDialog] = useConfirm();

    const runNow = () => {
        void run(draft.language, draft.code, draft.stdin);

        if (!isDesktop) {
            setTab('result');
        }
    };

    const askReset = () =>
        confirm({
            title: 'Kembalikan kode awal?',
            description:
                'Kode yang sekarang di bahasa ini akan diganti contoh awal.',
            confirmLabel: 'Kembalikan',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: draft.resetCode,
        });

    const editor = (
        <CodeEditor
            value={draft.code}
            onChange={draft.setCode}
            language={draft.language}
            fontSize={draft.fontSize}
            onRun={runNow}
            onReady={setView}
        />
    );

    if (isDesktop) {
        return (
            <div className="flex flex-col gap-5">
                <div className="flex flex-col gap-1">
                    <h1 className="font-heading text-2xl font-bold tracking-tight md:text-3xl">
                        Editor
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Latihan bebas: tulis kode, isi input sendiri, lalu
                        jalankan. Tidak dinilai dan tidak disimpan di server.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <LanguagePicker
                        value={draft.language}
                        onChange={draft.setLanguage}
                    />
                    <FontButtons
                        size={draft.fontSize}
                        onChange={draft.setFontSize}
                    />
                    <Button variant="ghost" size="sm" onClick={askReset}>
                        <RotateCcw aria-hidden="true" />
                        Kode awal
                    </Button>
                    <div className="ml-auto flex items-center gap-3">
                        <kbd className="hidden font-mono text-xs text-muted-foreground lg:inline">
                            {isMac ? '⌘' : 'Ctrl'} + Enter
                        </kbd>
                        <RunButton running={running} onClick={runNow} />
                    </div>
                </div>

                <div className="h-[min(58vh,560px)] min-h-80 overflow-hidden rounded-2xl bg-editor py-1">
                    {editor}
                </div>

                <Card className="gap-4 p-5">
                    <h2 className="font-heading text-base font-bold">
                        Input sendiri
                    </h2>
                    <div className="grid gap-5 lg:grid-cols-2">
                        <StdinField
                            value={draft.stdin}
                            onChange={draft.setStdin}
                        />
                        <div className="flex min-w-0 flex-col gap-1.5">
                            <span className="text-xs font-semibold text-muted-foreground">
                                Hasil
                            </span>
                            <RunOutput state={state} />
                        </div>
                    </div>
                </Card>
                {confirmDialog}
            </div>
        );
    }

    const resultBadge =
        state.kind === 'done'
            ? state.result.status === 'ok'
                ? 'bg-success'
                : 'bg-destructive'
            : state.kind === 'error'
              ? 'bg-destructive'
              : null;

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
            {/* The keyboard leaves little room: give it all to the code. */}
            {!viewport?.keyboardOpen && (
                <>
                    <MobilePageBar
                        title="Editor"
                        backHref={app.dashboard().url}
                        actions={
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Kembalikan kode awal"
                                onClick={askReset}
                            >
                                <RotateCcw />
                            </Button>
                        }
                    />
                    <div
                        role="tablist"
                        aria-label="Bagian editor"
                        className="grid shrink-0 grid-cols-2 border-b bg-card"
                    >
                        {(
                            [
                                ['code', 'Kode'],
                                ['result', 'Hasil'],
                            ] as const
                        ).map(([id, label]) => (
                            <button
                                key={id}
                                role="tab"
                                type="button"
                                aria-selected={tab === id}
                                onClick={() => setTab(id)}
                                className={cn(
                                    'relative flex h-12 items-center justify-center gap-2 text-sm font-semibold text-muted-foreground outline-none focus-visible:bg-muted',
                                    tab === id &&
                                        'text-foreground after:absolute after:inset-x-6 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary',
                                )}
                            >
                                {label}
                                {id === 'result' && running && (
                                    <Spinner className="size-3.5" />
                                )}
                                {id === 'result' && !running && resultBadge && (
                                    <span
                                        aria-hidden="true"
                                        className={cn(
                                            'size-2 rounded-full',
                                            resultBadge,
                                        )}
                                    />
                                )}
                            </button>
                        ))}
                    </div>
                </>
            )}

            {tab === 'code' ? (
                <div className="flex min-h-0 flex-1 flex-col bg-editor">
                    <div className="flex shrink-0 items-center justify-between gap-2 px-3 py-2">
                        <LanguagePicker
                            value={draft.language}
                            onChange={draft.setLanguage}
                            className="w-36 border-white/10 bg-white/5 text-[var(--code-text)]"
                        />
                        <FontButtons
                            size={draft.fontSize}
                            onChange={draft.setFontSize}
                            dark
                        />
                    </div>
                    <div className="relative min-h-0 flex-1">
                        {editor}
                        <RunButton
                            running={running}
                            onClick={runNow}
                            size="sm"
                            className="absolute right-3 bottom-3 rounded-full shadow-lg"
                        />
                    </div>
                    <SymbolBar
                        view={view}
                        indent={
                            draft.language === 'go'
                                ? '\t'
                                : draft.language === 'javascript'
                                  ? '  '
                                  : '    '
                        }
                    />
                </div>
            ) : (
                <div className="flex min-h-0 flex-1 flex-col">
                    <div className="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-4">
                        <Card className="gap-3 p-4">
                            <StdinField
                                value={draft.stdin}
                                onChange={draft.setStdin}
                            />
                        </Card>
                        <Card className="gap-3 p-4">
                            <h2 className="font-heading text-base font-bold">
                                Hasil
                            </h2>
                            <RunOutput state={state} />
                        </Card>
                    </div>
                    <div className="grid shrink-0 grid-cols-2 gap-2 border-t bg-card p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
                        <Button
                            variant="outline"
                            onClick={() => setTab('code')}
                        >
                            Kembali ke kode
                        </Button>
                        <RunButton running={running} onClick={runNow} />
                    </div>
                </div>
            )}
            {confirmDialog}
        </div>
    );
}
