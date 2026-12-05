/**
 * Splits an AI review reply into text and attachment cards. The server
 * already dropped tokens that point at nothing in a finished reply; this
 * checks again because a reply still streaming has not been cleaned yet.
 */
export type ReviewSegment =
    | { type: 'text'; text: string }
    | { type: 'snap'; submit: number; from: number; to: number }
    | { type: 'diff'; from: number; to: number }
    | {
          type: 'fix';
          submit: number;
          from: number;
          to: number;
          code: string;
          language: string;
      }
    | { type: 'file'; file: number; page: number };

export type ReferenceTargets = {
    /** Line count of each submit, by submit number. */
    submitLines: Map<number, number>;
    /** Page count of each material file, by file number. */
    filePages: Map<number, number>;
};

const TOKEN = /^\s*\[\[([a-z]+):([^\]\n]+)\]\]\s*$/;

const INLINE_TOKEN = /\[\[([a-z]+):([^\]\n]+)\]\]/g;

/** Markdown link a file token inside a sentence becomes; see fileLinkTarget. */
const FILE_LINK = /^#cw-file-(\d+)-(\d+)$/;

export function fileLinkTarget(
    href: string | undefined,
): { file: number; page: number } | null {
    const match = FILE_LINK.exec(href ?? '');

    return match ? { file: Number(match[1]), page: Number(match[2]) } : null;
}

function linesValid(
    targets: ReferenceTargets,
    submit: number,
    from: number,
    to: number,
): boolean {
    const count = targets.submitLines.get(submit);

    return count !== undefined && from >= 1 && to >= from && to <= count;
}

function parseToken(
    kind: string,
    body: string,
    targets: ReferenceTargets,
): ReviewSegment | null {
    if (kind === 'snap' || kind === 'fix') {
        const match = /^(\d+)#L(\d+)(?:-(\d+))?$/.exec(body);

        if (!match) {
            return null;
        }

        const submit = Number(match[1]);
        const from = Number(match[2]);
        const to = Number(match[3] ?? match[2]);

        if (!linesValid(targets, submit, from, to)) {
            return null;
        }

        return kind === 'snap'
            ? { type: 'snap', submit, from, to }
            : { type: 'fix', submit, from, to, code: '', language: '' };
    }

    if (kind === 'diff') {
        const match = /^(\d+)\.\.(\d+)$/.exec(body);

        if (!match) {
            return null;
        }

        const from = Number(match[1]);
        const to = Number(match[2]);

        return from !== to &&
            targets.submitLines.has(from) &&
            targets.submitLines.has(to)
            ? { type: 'diff', from, to }
            : null;
    }

    if (kind === 'file') {
        const match = /^(\d+)#p(\d+)$/.exec(body);
        const pages = match
            ? targets.filePages.get(Number(match[1]))
            : undefined;

        if (!match || pages === undefined) {
            return null;
        }

        const page = Number(match[2]);

        return page >= 1 && page <= pages
            ? { type: 'file', file: Number(match[1]), page }
            : null;
    }

    return null;
}

export function parseReview(
    content: string,
    targets: ReferenceTargets,
): ReviewSegment[] {
    const text = content
        // Follow-up questions live in their own list.
        .replace(/\[\[ask:[^\]\n]*\]\]/g, '')
        // A token still streaming in.
        .replace(/\[\[[^\]\n]*\]?$/, '');

    const lines = text.split('\n');
    const segments: ReviewSegment[] = [];
    let buffer: string[] = [];
    // Cards from tokens written inside a sentence wait for the end of their
    // paragraph or list, so the text around them stays in one piece.
    let pending: ReviewSegment[] = [];
    let inFence = false;

    const flush = () => {
        const joined = buffer.join('\n').trim();

        if (joined !== '') {
            segments.push({ type: 'text', text: joined });
        }

        buffer = [];
        segments.push(...pending);
        pending = [];
    };

    /**
     * Tokens inside a sentence: a file page becomes an inline link, a
     * snippet or diff becomes a card after the block, anything else goes.
     */
    const inline = (line: string): string =>
        line.replace(INLINE_TOKEN, (_, kind: string, body: string) => {
            const segment = parseToken(kind, body.trim(), targets);

            if (segment?.type === 'file') {
                return `[hal. ${segment.page}](#cw-file-${segment.file}-${segment.page})`;
            }

            if (segment?.type === 'snap' || segment?.type === 'diff') {
                pending.push(segment);
            }

            return '';
        });

    for (let index = 0; index < lines.length; index++) {
        const line = lines[index];

        if (/^\s*```/.test(line)) {
            inFence = !inFence;
        }

        const match = inFence ? null : TOKEN.exec(line);

        if (!match) {
            if (!inFence && line.trim() === '' && pending.length > 0) {
                flush();
            }

            buffer.push(inFence ? line : inline(line));

            continue;
        }

        const segment = parseToken(match[1], match[2].trim(), targets);

        if (!segment) {
            continue;
        }

        if (segment.type === 'fix') {
            // The corrected code is the fenced block right after the token.
            let next = index + 1;

            while (next < lines.length && lines[next].trim() === '') {
                next++;
            }

            const fence = /^\s*```(\w*)/.exec(lines[next] ?? '');

            if (!fence) {
                continue;
            }

            const code: string[] = [];
            let end = next + 1;

            while (end < lines.length && !/^\s*```/.test(lines[end])) {
                code.push(lines[end]);
                end++;
            }

            segment.code = code.join('\n');
            segment.language = fence[1];
            index = end;
        }

        flush();
        segments.push(segment);
    }

    flush();

    return segments;
}
