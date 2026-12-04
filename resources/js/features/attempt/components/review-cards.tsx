import { FileText, Image as ImageIcon } from 'lucide-react';
import { useMemo } from 'react';
import type { ReactNode } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { highlightLines } from '@/features/editor/lib/highlight';
import type { Token } from '@/features/editor/lib/highlight';
import { cn } from '@/lib/utils';

import { diffHunks, diffLines } from '../lib/line-diff';
import type { ReviewMaterial } from '../types';

/** Unchanged lines shown around the cited ones. */
const CONTEXT = 3;

type Row = {
    number: number | null;
    tokens: Token[];
    mark?: 'added' | 'removed' | 'focus' | 'gap';
};

function CardFrame({
    title,
    meta,
    children,
}: {
    title: string;
    meta: string;
    children: ReactNode;
}) {
    return (
        <figure className="mt-3 overflow-hidden rounded-lg border">
            <figcaption className="flex items-baseline justify-between gap-3 border-b bg-muted/50 px-3 py-1.5 text-xs">
                <span className="font-semibold">{title}</span>
                <span className="text-muted-foreground">{meta}</span>
            </figcaption>
            {children}
        </figure>
    );
}

function CodeRows({ rows }: { rows: Row[] }) {
    return (
        <pre className="overflow-x-auto bg-ink py-2 font-mono text-[12.5px] leading-relaxed text-cream">
            <code className="table min-w-full">
                {rows.map((row, index) =>
                    row.mark === 'gap' ? (
                        <span key={index} className="table-row text-cream/35">
                            <span className="table-cell w-10 pr-3 pl-3 text-right select-none">
                                ⋯
                            </span>
                            <span className="table-cell" />
                        </span>
                    ) : (
                        <span
                            key={index}
                            className={cn(
                                'table-row',
                                row.mark === 'added' && 'bg-success/20',
                                row.mark === 'removed' && 'bg-destructive/25',
                                row.mark === 'focus' && 'bg-primary/20',
                            )}
                        >
                            <span className="table-cell w-10 pr-3 pl-3 text-right text-cream/35 select-none">
                                {row.mark === 'added'
                                    ? '+'
                                    : row.mark === 'removed'
                                      ? '−'
                                      : row.number}
                            </span>
                            <span className="table-cell pr-4 whitespace-pre">
                                {row.tokens.length === 0
                                    ? ' '
                                    : row.tokens.map((token, j) => (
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
                    ),
                )}
            </code>
        </pre>
    );
}

/** "Submit 2, baris 4–9" */
function where(submit: number, from: number, to: number): string {
    return `Submit ${submit}, baris ${from === to ? from : `${from}–${to}`}`;
}

export function SnapCard({
    code,
    language,
    submit,
    from,
    to,
}: {
    code: string;
    language: LanguageId;
    submit: number;
    from: number;
    to: number;
}) {
    const rows = useMemo(() => {
        const lines = highlightLines(code.replace(/\n+$/, ''), language);
        const start = Math.max(1, from - CONTEXT);
        const end = Math.min(lines.length, to + CONTEXT);

        return lines.slice(start - 1, end).map((tokens, index): Row => ({
            number: start + index,
            tokens,
            mark:
                start + index >= from && start + index <= to
                    ? 'focus'
                    : undefined,
        }));
    }, [code, language, from, to]);

    return (
        <CardFrame title="Kode kamu" meta={where(submit, from, to)}>
            <CodeRows rows={rows} />
        </CardFrame>
    );
}

function highlightOne(text: string, language: LanguageId): Token[] {
    return highlightLines(text, language)[0] ?? [];
}

export function DiffCard({
    before,
    after,
    language,
    from,
    to,
}: {
    before: string;
    after: string;
    language: LanguageId;
    from: number;
    to: number;
}) {
    const rows = useMemo(() => {
        const hunks = diffHunks(diffLines(before, after));

        return hunks.map((line): Row =>
            line.kind === 'gap'
                ? { number: null, tokens: [], mark: 'gap' }
                : {
                      number: line.number,
                      tokens: highlightOne(line.text, language),
                      mark: line.kind === 'same' ? undefined : line.kind,
                  },
        );
    }, [before, after, language]);

    return (
        <CardFrame title="Perubahan" meta={`Submit ${from} → ${to}`}>
            {rows.length === 0 ? (
                <p className="px-3 py-2 text-xs text-muted-foreground">
                    Kodenya sama persis.
                </p>
            ) : (
                <CodeRows rows={rows} />
            )}
        </CardFrame>
    );
}

export function FixCard({
    code,
    fix,
    language,
    submit,
    from,
    to,
}: {
    code: string;
    fix: string;
    language: LanguageId;
    submit: number;
    from: number;
    to: number;
}) {
    const rows = useMemo(() => {
        const original = code
            .replace(/\n+$/, '')
            .split('\n')
            .slice(from - 1, to);
        const hunks = diffLines(original.join('\n'), fix);

        return hunks.map((line): Row => ({
            number: line.kind === 'same' ? from + line.number - 1 : null,
            tokens: highlightOne(line.text, language),
            mark: line.kind === 'same' ? undefined : line.kind,
        }));
    }, [code, fix, language, from, to]);

    return (
        <CardFrame title="Saran perbaikan" meta={where(submit, from, to)}>
            <CodeRows rows={rows} />
        </CardFrame>
    );
}

export function FileCard({
    material,
    page,
    onOpen,
}: {
    material: ReviewMaterial;
    page: number;
    onOpen: () => void;
}) {
    const Icon = material.kind === 'pdf' ? FileText : ImageIcon;

    return (
        <button
            type="button"
            onClick={onOpen}
            className="mt-3 flex w-full items-center gap-3 rounded-lg border px-3 py-2.5 text-left transition-colors hover:bg-muted/50"
        >
            <span className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                <Icon className="size-4" aria-hidden="true" />
            </span>
            <span className="flex min-w-0 flex-col">
                <span className="truncate text-sm font-semibold">
                    {material.name}
                </span>
                <span className="text-xs text-muted-foreground">
                    {material.kind === 'pdf'
                        ? `Halaman ${page}`
                        : 'Foto materi'}
                </span>
            </span>
        </button>
    );
}
