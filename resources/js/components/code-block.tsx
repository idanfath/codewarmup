import { useMemo } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { highlightLines } from '@/features/editor/lib/highlight';
import type { Token } from '@/features/editor/lib/highlight';

/** Fence names the AI or a statement may use, mapped to our languages. */
const fenceLanguages: Record<string, LanguageId> = {
    python: 'python',
    python3: 'python',
    py: 'python',
    cpp: 'cpp',
    'c++': 'cpp',
    cc: 'cpp',
    c: 'c',
    java: 'java',
    javascript: 'javascript',
    js: 'javascript',
    go: 'go',
    golang: 'go',
};

function fenceLanguage(fence: string | undefined): LanguageId | null {
    return fenceLanguages[(fence ?? '').toLowerCase()] ?? null;
}

/**
 * Code shown like the editor: dark, line numbers, syntax colours for the
 * site's languages (other fences, such as text or input, stay plain).
 */
export default function CodeBlock({
    code,
    language,
    className,
}: {
    code: string;
    /** A site language, or any fence name (py, c++, text…). */
    language: string | undefined;
    className?: string;
}) {
    const lines = useMemo((): Token[][] => {
        const text = code.replace(/\n$/, '');
        const languageId = fenceLanguage(language);

        return languageId
            ? highlightLines(text, languageId)
            : text
                  .split('\n')
                  .map((line) => (line ? [{ text: line, className: '' }] : []));
    }, [code, language]);

    return (
        <pre
            className={
                className ??
                'scrollbar-subtle overflow-x-auto rounded-lg bg-ink py-3 font-mono text-[13px] leading-relaxed text-cream'
            }
        >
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
