import { useCallback, useEffect, useRef, useState } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { jsonHeaders } from '@/lib/http';
import attempts from '@/routes/app/attempts';

import { problemStarters } from '../lib/starters';

const SAVE_DELAY_MS = 1000;

export type SaveState = 'saved' | 'pending' | 'error';

/**
 * The code of a running attempt, one draft per language. Changes are saved
 * to the server a second after typing stops, and flushed when the tab is
 * hidden or closed, so another device picks up where this one left off.
 */
export function useAttemptCode(
    attemptId: number,
    initialLanguage: LanguageId,
    initialDrafts: Partial<Record<LanguageId, string>>,
) {
    const [language, setLanguageState] = useState(initialLanguage);
    const [drafts, setDrafts] = useState(initialDrafts);
    const [saveState, setSaveState] = useState<SaveState>('saved');
    const pending = useRef<{ language: LanguageId; code: string } | null>(null);
    const timer = useRef<number | null>(null);

    const code = drafts[language] ?? problemStarters[language];

    const flush = useCallback(
        (keepalive = false) => {
            if (timer.current !== null) {
                window.clearTimeout(timer.current);
                timer.current = null;
            }

            const body = pending.current;

            if (!body) {
                return;
            }

            pending.current = null;

            void fetch(attempts.draft.url(attemptId), {
                method: 'PUT',
                credentials: 'same-origin',
                keepalive,
                headers: {
                    ...jsonHeaders(),
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(body),
            })
                .then((response) =>
                    setSaveState(
                        response.ok || response.status === 409
                            ? 'saved'
                            : 'error',
                    ),
                )
                .catch(() => setSaveState('error'));
        },
        [attemptId],
    );

    const schedule = useCallback(
        (next: { language: LanguageId; code: string }) => {
            pending.current = next;
            setSaveState('pending');

            if (timer.current !== null) {
                window.clearTimeout(timer.current);
            }

            timer.current = window.setTimeout(() => flush(), SAVE_DELAY_MS);
        },
        [flush],
    );

    useEffect(() => {
        const onHide = () => {
            if (document.visibilityState === 'hidden') {
                flush(true);
            }
        };
        const onUnload = () => flush(true);

        document.addEventListener('visibilitychange', onHide);
        window.addEventListener('pagehide', onUnload);

        return () => {
            document.removeEventListener('visibilitychange', onHide);
            window.removeEventListener('pagehide', onUnload);
            // Leaving through an Inertia visit: save what is left.
            flush(true);
        };
    }, [flush]);

    const setCode = useCallback(
        (value: string) => {
            setDrafts((current) => ({ ...current, [language]: value }));
            schedule({ language, code: value });
        },
        [language, schedule],
    );

    const setLanguage = useCallback(
        (next: LanguageId) => {
            setLanguageState(next);
            schedule({
                language: next,
                code: drafts[next] ?? problemStarters[next],
            });
        },
        [drafts, schedule],
    );

    const resetCode = useCallback(
        () => setCode(problemStarters[language]),
        [language, setCode],
    );

    return { language, code, setCode, setLanguage, resetCode, saveState };
}
