import { TriangleAlert } from 'lucide-react';
import { createElement, useMemo } from 'react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';
import {
    checkSvg,
    parseDataVisual,
    SVG_ATTRIBUTES,
    SVG_CLASSES,
    SVG_TAGS,
} from '@/lib/visuals';
import type {
    ArrayVisual,
    BarsVisual,
    GridVisual,
    Tone,
    VisualKind,
} from '@/lib/visuals';

/*
 * Draws ```array, ```grid, ```bars and ```svg blocks (resources/js/lib/visuals.ts).
 * Colours come from the design tokens, so every picture follows the theme.
 */

const toneCell: Record<Tone, string> = {
    ember: 'border-primary/50 bg-primary/15 text-ember-text',
    success: 'border-success/50 bg-success-soft text-success',
    warning: 'border-warning/50 bg-warning-soft text-warning',
    danger: 'border-destructive/50 bg-destructive-soft text-destructive',
    muted: 'border-border bg-muted text-muted-foreground',
};

const toneBar: Record<Tone, string> = {
    ember: 'bg-primary',
    success: 'bg-success',
    warning: 'bg-warning',
    danger: 'bg-destructive',
    muted: 'bg-muted-foreground',
};

const toneRing: Record<Tone, string> = {
    ember: 'ring-primary',
    success: 'ring-success',
    warning: 'ring-warning',
    danger: 'ring-destructive',
    muted: 'ring-muted-foreground',
};

/**
 * Few cells are drawn large so a small example fills its box; many shrink
 * so they still fit. Phones always get the small size.
 */
type Size = 'lg' | 'md' | 'sm';

const sizeFor = (count: number, large: number, medium: number): Size =>
    count <= large ? 'lg' : count <= medium ? 'md' : 'sm';

const cellSize: Record<Size, string> = {
    lg: 'size-12 text-base',
    md: 'size-10 text-sm',
    sm: 'size-9 text-sm',
};

const columnWidth: Record<Size, string> = {
    lg: 'w-12',
    md: 'w-10',
    sm: 'w-9',
};

const barWidth: Record<Size, string> = {
    lg: 'w-12 max-sm:w-8',
    md: 'w-9 max-sm:w-7',
    sm: 'w-7',
};

const barUnit: Record<Size, number> = { lg: 28, md: 22, sm: 16 };

function Cell({
    value,
    tone,
    size,
    className,
}: {
    value: string;
    tone?: Tone;
    size: Size;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'grid shrink-0 place-items-center rounded-md border font-mono tabular-nums max-sm:size-8 max-sm:text-xs',
                cellSize[size],
                tone ? toneCell[tone] : 'bg-card',
                className,
            )}
        >
            {value}
        </div>
    );
}

function ArrayView({ visual }: { visual: ArrayVisual }) {
    const toneAt = (i: number) =>
        visual.highlights.find((h) => i >= h.from && i <= h.to)?.tone;
    const indices = visual.values.map((_, k) => visual.start + k);
    const labelled = visual.highlights.filter((h) => h.label);
    const size = sizeFor(visual.values.length, 8, 16);
    const column = cn(columnWidth[size], 'max-sm:w-8');

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex gap-1">
                <div className="w-16 shrink-0" />
                {indices.map((i) => (
                    <div
                        key={i}
                        className={cn(
                            'shrink-0 text-center font-mono text-[11px] text-muted-foreground',
                            column,
                        )}
                    >
                        {i}
                    </div>
                ))}
            </div>
            <div className="flex gap-1">
                <div className="w-16 shrink-0 self-center text-xs text-muted-foreground">
                    a
                </div>
                {visual.values.map((value, k) => (
                    <Cell
                        key={k}
                        value={value}
                        size={size}
                        tone={toneAt(indices[k])}
                    />
                ))}
            </div>
            {visual.rows.map((row) => (
                <div key={row.label} className="flex gap-1">
                    <div className="w-16 shrink-0 self-center truncate text-xs text-muted-foreground">
                        {row.label}
                    </div>
                    {row.values.map((value, k) => (
                        <Cell
                            key={k}
                            value={value}
                            size={size}
                            className="bg-muted/40"
                        />
                    ))}
                </div>
            ))}
            {visual.pointers.length > 0 && (
                <div className="flex gap-1">
                    <div className="w-16 shrink-0" />
                    {indices.map((i) => {
                        const pointer = visual.pointers.find((p) => p.at === i);

                        return (
                            <div
                                key={i}
                                className={cn(
                                    'shrink-0 text-center font-mono text-xs font-bold text-ember-text',
                                    column,
                                )}
                            >
                                {pointer ? `↑${pointer.label}` : ''}
                            </div>
                        );
                    })}
                </div>
            )}
            {labelled.length > 0 && (
                <div className="mt-1 flex flex-wrap gap-x-4 gap-y-1 pl-17 text-xs max-sm:pl-0">
                    {labelled.map((h) => (
                        <span
                            key={`${h.from}-${h.to}`}
                            className="inline-flex items-center gap-1.5"
                        >
                            <span
                                className={cn(
                                    'size-2.5 rounded-sm',
                                    toneBar[h.tone],
                                )}
                            />
                            {h.label} (
                            {h.from === h.to ? h.from : `${h.from}–${h.to}`})
                        </span>
                    ))}
                </div>
            )}
        </div>
    );
}

function GridView({ visual }: { visual: GridVisual }) {
    const toneAt = (r: number, c: number) =>
        visual.highlights.find((h) => h.row === r && h.col === c)?.tone;
    const labelled = visual.highlights.filter((h) => h.label);
    const size = sizeFor(visual.cells[0]?.length ?? 0, 6, 10);

    return (
        <div className="flex flex-col gap-1">
            {visual.cells.map((row, r) => (
                <div key={r} className="flex gap-1">
                    {row.map((value, c) => (
                        <Cell
                            key={c}
                            size={size}
                            value={
                                value === '#' ? '' : value === '.' ? '' : value
                            }
                            tone={
                                toneAt(r + 1, c + 1) ??
                                (value === '#' ? 'muted' : undefined)
                            }
                            className={
                                value === '#' && !toneAt(r + 1, c + 1)
                                    ? 'bg-foreground/80'
                                    : undefined
                            }
                        />
                    ))}
                </div>
            ))}
            {labelled.length > 0 && (
                <div className="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                    {labelled.map((h) => (
                        <span
                            key={`${h.row}-${h.col}`}
                            className="inline-flex items-center gap-1.5"
                        >
                            <span
                                className={cn(
                                    'size-2.5 rounded-sm',
                                    toneBar[h.tone],
                                )}
                            />
                            {h.label} ({h.row},{h.col})
                        </span>
                    ))}
                </div>
            )}
        </div>
    );
}

function BarsView({ visual }: { visual: BarsVisual }) {
    const size = sizeFor(visual.heights.length, 8, 16);
    const unit = barUnit[size];
    const top = Math.max(
        ...visual.heights.map((h, i) => h + (visual.water[i] ?? 0)),
        1,
    );
    const toneAt = (i: number) =>
        visual.highlights.find((h) => i >= h.from && i <= h.to)?.tone;
    const labelled = visual.highlights.filter((h) => h.label);

    return (
        <div className="flex flex-col gap-1.5">
            <div
                className="flex items-end gap-0.5 border-b-2 border-foreground/40"
                style={{ height: top * unit }}
            >
                {visual.heights.map((height, k) => {
                    const water = visual.water[k] ?? 0;
                    const highlight = toneAt(visual.start + k);

                    return (
                        <div
                            key={k}
                            className={cn(
                                'flex shrink-0 flex-col',
                                barWidth[size],
                            )}
                        >
                            {water > 0 && (
                                <div
                                    className={cn(
                                        'rounded-t-[3px] bg-sky-400/50 dark:bg-sky-500/40',
                                        highlight && [
                                            'ring-2 ring-inset',
                                            toneRing[highlight],
                                        ],
                                    )}
                                    style={{ height: water * unit }}
                                />
                            )}
                            <div
                                className="rounded-t-[3px] bg-muted-foreground/70"
                                style={{ height: height * unit }}
                            />
                        </div>
                    );
                })}
            </div>
            <div className="flex gap-0.5">
                {visual.heights.map((height, k) => (
                    <div
                        key={k}
                        className={cn(
                            'shrink-0 text-center font-mono text-[11px] text-muted-foreground',
                            barWidth[size],
                        )}
                    >
                        {height}
                    </div>
                ))}
            </div>
            {(visual.water.length > 0 || labelled.length > 0) && (
                <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs">
                    {visual.water.length > 0 && (
                        <span className="inline-flex items-center gap-1.5">
                            <span className="size-2.5 rounded-sm bg-sky-400/60" />
                            air: {visual.water.reduce((a, b) => a + b, 0)}{' '}
                            satuan
                        </span>
                    )}
                    {labelled.map((h) => (
                        <span
                            key={`${h.from}-${h.to}`}
                            className="inline-flex items-center gap-1.5"
                        >
                            <span
                                className={cn(
                                    'size-2.5 rounded-sm',
                                    toneBar[h.tone],
                                )}
                            />
                            {h.label} (
                            {h.from === h.to ? h.from : `${h.from}–${h.to}`})
                        </span>
                    ))}
                </div>
            )}
        </div>
    );
}

/** What each preset SVG class looks like. */
const svgClass: Record<string, string> = {
    block: 'fill-muted-foreground/70',
    water: 'fill-sky-400/60 dark:fill-sky-500/50',
    ground: 'stroke-foreground/50 [stroke-width:2]',
    line: 'stroke-foreground/70 fill-none [stroke-width:1.5]',
    arrow: 'stroke-primary fill-none [stroke-width:2]',
    ember: 'fill-primary',
    success: 'fill-success',
    'muted-fill': 'fill-muted',
    outline:
        'fill-none stroke-primary [stroke-dasharray:4_3] [stroke-width:1.5]',
    label: 'fill-foreground font-mono text-[11px]',
    small: 'fill-muted-foreground font-mono text-[9px]',
};

const reactName = (name: string): string =>
    name === 'class'
        ? 'className'
        : name.replace(/-([a-z])/g, (_, c: string) => c.toUpperCase());

/**
 * Rebuilds the SVG from the parsed tree with only the allowed tags,
 * attributes and classes; nothing is ever inserted as raw markup.
 */
function buildSvg(source: string): ReactNode {
    const doc = new DOMParser().parseFromString(source, 'image/svg+xml');

    if (doc.querySelector('parsererror')) {
        return null;
    }

    const walk = (node: Node, key: number): ReactNode => {
        if (node.nodeType === Node.TEXT_NODE) {
            return node.parentElement?.localName === 'text'
                ? node.textContent
                : null;
        }

        if (node.nodeType !== Node.ELEMENT_NODE) {
            return null;
        }

        const element = node as Element;

        if (!SVG_TAGS.includes(element.localName)) {
            return null;
        }

        const props: Record<string, unknown> = { key };

        for (const { name, value } of Array.from(element.attributes)) {
            if (!SVG_ATTRIBUTES.includes(name) || name === 'xmlns') {
                continue;
            }

            props[reactName(name)] =
                name === 'class'
                    ? cn(
                          value
                              .split(/\s+/)
                              .filter((c) => SVG_CLASSES.includes(c))
                              .map((c) => svgClass[c]),
                      )
                    : value;
        }

        if (element.localName === 'svg') {
            // Drawn at one pixel per viewBox unit (so text classes keep their
            // size), shrinking only when the column is narrower.
            const viewBoxWidth = Number(
                element.getAttribute('viewBox')?.trim().split(/\s+/)[2],
            );
            props.width = viewBoxWidth > 0 ? viewBoxWidth : undefined;
            props.height = undefined;
            props.className = cn(
                'h-auto max-w-full',
                props.className as string,
            );
            props.role = 'img';
        }

        return createElement(
            element.localName,
            props,
            ...Array.from(element.childNodes).map((child, i) => walk(child, i)),
        );
    };

    return walk(doc.documentElement, 0);
}

/** Shown when a picture cannot be drawn, so the text still reads (SRS NF-04). */
function VisualError({ source }: { source: string }) {
    return (
        <div className="mt-3 flex flex-col gap-2 rounded-md border border-dashed bg-muted/40 px-3 py-2.5 text-sm">
            <p className="flex items-center gap-2 text-muted-foreground">
                <TriangleAlert className="size-4 shrink-0" aria-hidden="true" />
                Gambar ini gagal ditampilkan. Bagian lain tetap bisa dibaca.
            </p>
            <details className="text-xs text-muted-foreground">
                <summary className="cursor-pointer font-semibold">
                    Lihat teks gambar
                </summary>
                <pre className="mt-2 overflow-x-auto font-mono leading-relaxed">
                    {source.trim()}
                </pre>
            </details>
        </div>
    );
}

export function VisualFigure({
    kind,
    source,
}: {
    kind: VisualKind;
    source: string;
}) {
    const content = useMemo((): ReactNode => {
        if (kind === 'svg') {
            return checkSvg(source) === null ? buildSvg(source) : null;
        }

        const visual = parseDataVisual(kind, source);

        if (typeof visual === 'string') {
            return null;
        }

        return visual.kind === 'array' ? (
            <ArrayView visual={visual} />
        ) : visual.kind === 'bars' ? (
            <BarsView visual={visual} />
        ) : (
            <GridView visual={visual} />
        );
    }, [kind, source]);

    if (!content) {
        return <VisualError source={source} />;
    }

    return (
        <figure className="mt-3 scrollbar-subtle overflow-x-auto rounded-lg border bg-surface-warm/40 p-3">
            {content}
        </figure>
    );
}
