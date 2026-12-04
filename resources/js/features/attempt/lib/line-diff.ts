export type DiffLine = {
    kind: 'same' | 'added' | 'removed';
    text: string;
    /** Line number in the old file (same, removed) or the new one (added). */
    number: number;
};

/** A gap between hunks: unchanged lines left out. */
export type DiffRow = DiffLine | { kind: 'gap' };

function splitLines(code: string): string[] {
    const trimmed = code.replace(/\r\n/g, '\n').replace(/\n+$/, '');

    return trimmed === '' ? [] : trimmed.split('\n');
}

/** Line diff by longest common subsequence; fine for submit-sized code. */
export function diffLines(before: string, after: string): DiffLine[] {
    const a = splitLines(before);
    const b = splitLines(after);
    const table = Array.from({ length: a.length + 1 }, () =>
        new Array<number>(b.length + 1).fill(0),
    );

    for (let i = a.length - 1; i >= 0; i--) {
        for (let j = b.length - 1; j >= 0; j--) {
            table[i][j] =
                a[i] === b[j]
                    ? table[i + 1][j + 1] + 1
                    : Math.max(table[i + 1][j], table[i][j + 1]);
        }
    }

    const lines: DiffLine[] = [];
    let i = 0;
    let j = 0;

    while (i < a.length || j < b.length) {
        if (i < a.length && j < b.length && a[i] === b[j]) {
            lines.push({ kind: 'same', text: b[j], number: j + 1 });
            i++;
            j++;
        } else if (
            i < a.length &&
            (j === b.length || table[i + 1][j] >= table[i][j + 1])
        ) {
            lines.push({ kind: 'removed', text: a[i], number: i + 1 });
            i++;
        } else {
            lines.push({ kind: 'added', text: b[j], number: j + 1 });
            j++;
        }
    }

    return lines;
}

/** Changed lines with a few unchanged ones around them. */
export function diffHunks(lines: DiffLine[], context = 2): DiffRow[] {
    const keep = new Set<number>();

    lines.forEach((line, index) => {
        if (line.kind !== 'same') {
            for (
                let k = Math.max(0, index - context);
                k <= Math.min(lines.length - 1, index + context);
                k++
            ) {
                keep.add(k);
            }
        }
    });

    const rows: DiffRow[] = [];
    let previous = -1;

    lines.forEach((line, index) => {
        if (!keep.has(index)) {
            return;
        }

        if (previous !== -1 && index > previous + 1) {
            rows.push({ kind: 'gap' });
        }

        rows.push(line);
        previous = index;
    });

    return rows;
}
