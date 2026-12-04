import { highlightCode } from '@lezer/highlight';

import type { LanguageId } from '@/components/brand/languages';

import { languageParser } from './languages';
import { syntaxClassHighlighter } from './syntax';

export type Token = { text: string; className: string };

/** Splits code into lines of highlighted tokens for a static code block. */
export function highlightLines(code: string, language: LanguageId): Token[][] {
    const lines: Token[][] = [[]];
    const tree = languageParser(language).parse(code);

    highlightCode(
        code,
        tree,
        syntaxClassHighlighter,
        (text, className) => lines[lines.length - 1].push({ text, className }),
        () => lines.push([]),
    );

    return lines;
}
