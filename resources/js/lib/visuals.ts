/**
 * Pictures in problem text and review replies, besides Mermaid:
 *
 * - ```array, ```grid and ```bars blocks hold data only; components draw them.
 * - ```svg blocks are drawings limited to a few SVG tags and our preset
 *   classes, rebuilt as React elements (never set as raw markup).
 *
 * This file has no imports: the browser renders with it, and the validator
 * runs it under Node (resources/js/server/visual-check.mjs), so both agree
 * on what is valid.
 */

export const VISUAL_KINDS = ['array', 'grid', 'bars', 'svg'] as const;

export type VisualKind = (typeof VISUAL_KINDS)[number];

export const isVisualKind = (kind: string | undefined): kind is VisualKind =>
    (VISUAL_KINDS as readonly string[]).includes(kind ?? '');

export type Tone = 'ember' | 'success' | 'warning' | 'muted' | 'danger';

const TONES: readonly string[] = [
    'ember',
    'success',
    'warning',
    'muted',
    'danger',
];

export const VISUAL_LIMITS = {
    maxCells: 30,
    maxRows: 3,
    maxCellChars: 6,
    maxGrid: 12,
    maxBarHeight: 12,
    maxSvgElements: 300,
};

export type Highlight = { from: number; to: number; tone: Tone; label: string };

export type ArrayVisual = {
    kind: 'array';
    start: number;
    values: string[];
    rows: { label: string; values: string[] }[];
    highlights: Highlight[];
    pointers: { at: number; label: string }[];
};

export type GridVisual = {
    kind: 'grid';
    cells: string[][];
    highlights: { row: number; col: number; tone: Tone; label: string }[];
};

export type BarsVisual = {
    kind: 'bars';
    start: number;
    heights: number[];
    water: number[];
    highlights: Highlight[];
};

export type DataVisual = ArrayVisual | GridVisual | BarsVisual;

const quoted = (text: string): string => /"([^"]*)"/.exec(text)?.[1] ?? '';

const toneOf = (word: string | undefined): Tone =>
    (TONES.includes(word ?? '') ? word : 'ember') as Tone;

const words = (text: string): string[] => text.split(/\s+/).filter(Boolean);

function keyed(line: string): [string, string] {
    const colon = line.indexOf(':');

    return colon === -1
        ? [line, '']
        : [line.slice(0, colon).trim(), line.slice(colon + 1).trim()];
}

function rangeHighlight(value: string): Highlight {
    const [range = '', word] = words(value);
    const [from, to = from] = range.split('-').map(Number);

    return { from, to, tone: toneOf(word), label: quoted(value) };
}

function outOfRange(
    indices: number[],
    first: number,
    last: number,
): number | undefined {
    return indices.find((i) => !Number.isInteger(i) || i < first || i > last);
}

function parseArray(lines: string[]): ArrayVisual | string {
    const visual: ArrayVisual = {
        kind: 'array',
        start: 0,
        values: [],
        rows: [],
        highlights: [],
        pointers: [],
    };

    for (const line of lines) {
        const [key, value] = keyed(line);

        if (key === 'values') {
            visual.values = words(value);
        } else if (key === 'start') {
            visual.start = Number(value);
        } else if (key.startsWith('row ')) {
            visual.rows.push({
                label: key.slice(4).trim(),
                values: words(value),
            });
        } else if (key === 'highlight') {
            visual.highlights.push(rangeHighlight(value));
        } else if (key === 'pointer') {
            visual.pointers.push({
                at: Number(words(value)[0]),
                label: quoted(value),
            });
        } else {
            return `unknown line "${line}" (use values, start, row <label>, highlight, pointer)`;
        }
    }

    if (!Number.isInteger(visual.start)) {
        return 'start must be an integer';
    }

    if (visual.values.length === 0) {
        return 'values is required';
    }

    if (visual.values.length > VISUAL_LIMITS.maxCells) {
        return `at most ${VISUAL_LIMITS.maxCells} cells (has ${visual.values.length})`;
    }

    if (visual.rows.length > VISUAL_LIMITS.maxRows) {
        return `at most ${VISUAL_LIMITS.maxRows} extra rows`;
    }

    if (visual.rows.some((row) => row.values.length !== visual.values.length)) {
        return 'every row must have as many cells as values';
    }

    if (
        [...visual.values, ...visual.rows.flatMap((row) => row.values)].some(
            (cell) => cell.length > VISUAL_LIMITS.maxCellChars,
        )
    ) {
        return `a cell holds at most ${VISUAL_LIMITS.maxCellChars} characters`;
    }

    const last = visual.start + visual.values.length - 1;
    const bad = outOfRange(
        [
            ...visual.highlights.flatMap((h) => [h.from, h.to]),
            ...visual.pointers.map((p) => p.at),
        ],
        visual.start,
        last,
    );

    return bad === undefined
        ? visual
        : `index ${bad} is outside the array (${visual.start}–${last})`;
}

function parseGrid(lines: string[]): GridVisual | string {
    const visual: GridVisual = { kind: 'grid', cells: [], highlights: [] };

    for (const line of lines) {
        if (line.startsWith('highlight:')) {
            const value = line.slice(10).trim();
            const [position = '', word] = words(value);
            const [row, col] = position.split(',').map(Number);
            visual.highlights.push({
                row,
                col,
                tone: toneOf(word),
                label: quoted(value),
            });
        } else {
            visual.cells.push(words(line));
        }
    }

    const width = visual.cells[0]?.length ?? 0;

    if (width === 0) {
        return 'the grid is empty';
    }

    if (visual.cells.some((row) => row.length !== width)) {
        return 'every grid row must have the same number of cells';
    }

    if (
        visual.cells.length > VISUAL_LIMITS.maxGrid ||
        width > VISUAL_LIMITS.maxGrid
    ) {
        return `a grid is at most ${VISUAL_LIMITS.maxGrid}×${VISUAL_LIMITS.maxGrid}`;
    }

    if (visual.cells.flat().some((cell) => cell.length > 3)) {
        return 'a grid cell holds at most 3 characters';
    }

    const bad = visual.highlights.find(
        (h) =>
            !(
                h.row >= 1 &&
                h.row <= visual.cells.length &&
                h.col >= 1 &&
                h.col <= width
            ),
    );

    return bad
        ? `highlight ${bad.row},${bad.col} is outside the grid (rows and columns start at 1)`
        : visual;
}

function parseBars(lines: string[]): BarsVisual | string {
    const visual: BarsVisual = {
        kind: 'bars',
        start: 0,
        heights: [],
        water: [],
        highlights: [],
    };

    for (const line of lines) {
        const [key, value] = keyed(line);

        if (key === 'heights') {
            visual.heights = words(value).map(Number);
        } else if (key === 'water') {
            visual.water = words(value).map(Number);
        } else if (key === 'start') {
            visual.start = Number(value);
        } else if (key === 'highlight') {
            visual.highlights.push(rangeHighlight(value));
        } else {
            return `unknown line "${line}" (use heights, water, start, highlight)`;
        }
    }

    const whole = (n: number) => Number.isInteger(n) && n >= 0;

    if (visual.heights.length === 0 || !visual.heights.every(whole)) {
        return 'heights must be whole numbers ≥ 0';
    }

    if (
        visual.water.length > 0 &&
        (visual.water.length !== visual.heights.length ||
            !visual.water.every(whole))
    ) {
        return 'water must have one whole number ≥ 0 per column';
    }

    if (visual.heights.length > VISUAL_LIMITS.maxCells) {
        return `at most ${VISUAL_LIMITS.maxCells} columns`;
    }

    if (
        visual.heights.some(
            (h, i) => h + (visual.water[i] ?? 0) > VISUAL_LIMITS.maxBarHeight,
        )
    ) {
        return `a column (bar + water) is at most ${VISUAL_LIMITS.maxBarHeight} high; use a smaller example`;
    }

    const last = visual.start + visual.heights.length - 1;
    const bad = outOfRange(
        visual.highlights.flatMap((h) => [h.from, h.to]),
        visual.start,
        last,
    );

    return bad === undefined
        ? visual
        : `index ${bad} is outside the columns (${visual.start}–${last})`;
}

/** The drawing data of a data block, or why it is invalid (sent back to the AI). */
export function parseDataVisual(
    kind: 'array' | 'grid' | 'bars',
    source: string,
): DataVisual | string {
    const lines = source
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);

    return kind === 'array'
        ? parseArray(lines)
        : kind === 'grid'
          ? parseGrid(lines)
          : parseBars(lines);
}

/** SVG the AI may write: these tags, attributes and classes only. */
export const SVG_TAGS: readonly string[] = [
    'svg',
    'g',
    'rect',
    'circle',
    'line',
    'polyline',
    'polygon',
    'path',
    'text',
];

export const SVG_ATTRIBUTES: readonly string[] = [
    'class',
    'viewBox',
    'x',
    'y',
    'width',
    'height',
    'rx',
    'cx',
    'cy',
    'r',
    'x1',
    'y1',
    'x2',
    'y2',
    'points',
    'd',
    'text-anchor',
    'dominant-baseline',
    'xmlns',
];

export const SVG_CLASSES: readonly string[] = [
    'block',
    'water',
    'ground',
    'line',
    'arrow',
    'ember',
    'success',
    'muted-fill',
    'outline',
    'label',
    'small',
];

/**
 * Checks an ```svg block as text (the server has no DOM). The renderer
 * drops anything outside the lists anyway; this tells the AI what to fix.
 */
export function checkSvg(source: string): string | null {
    const text = source.trim();

    if (!/^<svg[\s>]/.test(text) || !/<\/svg>\s*$/.test(text)) {
        return 'the block must be one <svg>…</svg> element';
    }

    if (!/<svg[^>]*\sviewBox="[\d.\s-]+"/.test(text)) {
        return 'the <svg> needs a numeric viewBox, e.g. viewBox="0 0 320 120"';
    }

    const tags = [...text.matchAll(/<\s*([a-zA-Z][\w:-]*)([^>]*)>/g)];

    if (tags.length > VISUAL_LIMITS.maxSvgElements) {
        return `at most ${VISUAL_LIMITS.maxSvgElements} elements`;
    }

    for (const [, tag, rest] of tags) {
        if (!SVG_TAGS.includes(tag)) {
            return `<${tag}> is not allowed (use ${SVG_TAGS.join(', ')})`;
        }

        for (const [, name, value] of rest.matchAll(
            /([a-zA-Z][\w:-]*)\s*=\s*"([^"]*)"/g,
        )) {
            if (!SVG_ATTRIBUTES.includes(name)) {
                return `attribute ${name} is not allowed (no style, fill or stroke: use the classes ${SVG_CLASSES.join(', ')})`;
            }

            if (name === 'class') {
                const unknown = words(value).filter(
                    (name) => !SVG_CLASSES.includes(name),
                );

                if (unknown.length > 0) {
                    return `unknown class ${unknown.join(', ')} (use ${SVG_CLASSES.join(', ')})`;
                }
            }
        }
    }

    return null;
}

/** Why a block is invalid, or null when it can be drawn. */
export function checkVisual(kind: VisualKind, source: string): string | null {
    if (kind === 'svg') {
        return checkSvg(source);
    }

    const visual = parseDataVisual(kind, source);

    return typeof visual === 'string' ? visual : null;
}
