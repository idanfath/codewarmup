import { useCallback, useEffect, useState } from 'react';

import type { LanguageId } from '@/components/brand/languages';

import { STARTER_STDIN, starters } from '../lib/starters';

const KEY = 'codewarmup:editor:v1';

type Draft = {
    language: LanguageId;
    code: Partial<Record<LanguageId, string>>;
    stdin: string;
    fontSize: number;
};

export const FONT_SIZES = { min: 12, max: 20, default: 14 } as const;

function load(fallbackLanguage: LanguageId): Draft {
    const empty: Draft = {
        language: fallbackLanguage,
        code: {},
        stdin: STARTER_STDIN,
        fontSize: FONT_SIZES.default,
    };

    try {
        const raw = window.localStorage.getItem(KEY);

        return raw
            ? { ...empty, ...(JSON.parse(raw) as Partial<Draft>) }
            : empty;
    } catch {
        return empty;
    }
}

/**
 * Keeps the playground's code (one draft per language), stdin and font size
 * in this browser only, so a reload or a language switch loses nothing.
 */
export function useEditorDraft(defaultLanguage: LanguageId) {
    const [draft, setDraft] = useState<Draft>(() => load(defaultLanguage));

    useEffect(() => {
        try {
            window.localStorage.setItem(KEY, JSON.stringify(draft));
        } catch {
            // Private mode or full storage: the draft just isn't kept.
        }
    }, [draft]);

    const code = draft.code[draft.language] ?? starters[draft.language];

    return {
        language: draft.language,
        code,
        stdin: draft.stdin,
        fontSize: draft.fontSize,
        setLanguage: useCallback(
            (language: LanguageId) => setDraft((d) => ({ ...d, language })),
            [],
        ),
        setCode: useCallback(
            (value: string) =>
                setDraft((d) => ({
                    ...d,
                    code: { ...d.code, [d.language]: value },
                })),
            [],
        ),
        setStdin: useCallback(
            (stdin: string) => setDraft((d) => ({ ...d, stdin })),
            [],
        ),
        setFontSize: useCallback(
            (size: number) =>
                setDraft((d) => ({
                    ...d,
                    fontSize: Math.min(
                        FONT_SIZES.max,
                        Math.max(FONT_SIZES.min, size),
                    ),
                })),
            [],
        ),
        resetCode: useCallback(
            () =>
                setDraft((d) => ({
                    ...d,
                    code: { ...d.code, [d.language]: starters[d.language] },
                })),
            [],
        ),
    };
}
