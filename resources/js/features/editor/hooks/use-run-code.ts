import { useCallback, useRef, useState } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { jsonHeaders } from '@/lib/http';
import app from '@/routes/app';

import type { RunResult } from '../types';

type RunState =
    | { kind: 'idle' }
    | { kind: 'running' }
    | { kind: 'done'; result: RunResult }
    | { kind: 'error'; message: string };

/** Sends code + stdin to the runner. A newer run cancels the older one. */
export function useRunCode() {
    const [state, setState] = useState<RunState>({ kind: 'idle' });
    const abortRef = useRef<AbortController | null>(null);

    const run = useCallback(
        async (language: LanguageId, code: string, stdin: string) => {
            abortRef.current?.abort();
            const controller = new AbortController();
            abortRef.current = controller;
            setState({ kind: 'running' });

            try {
                const response = await fetch(app.run.url(), {
                    method: 'POST',
                    credentials: 'same-origin',
                    signal: controller.signal,
                    headers: {
                        ...jsonHeaders(),
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ language, code, stdin }),
                });
                const data = (await response
                    .json()
                    .catch(() => ({}))) as Partial<RunResult> & {
                    message?: string;
                    errors?: Record<string, string[]>;
                };

                if (!response.ok) {
                    const firstError = data.errors
                        ? Object.values(data.errors)[0]?.[0]
                        : undefined;

                    setState({
                        kind: 'error',
                        message:
                            response.status === 429
                                ? 'Terlalu sering menjalankan. Tunggu sebentar, lalu coba lagi.'
                                : (firstError ??
                                  data.message ??
                                  'Gagal menjalankan kode. Coba lagi.'),
                    });

                    return;
                }

                setState({ kind: 'done', result: data as RunResult });
            } catch (error) {
                if ((error as Error).name === 'AbortError') {
                    return;
                }

                setState({
                    kind: 'error',
                    message:
                        'Koneksi terputus. Periksa internetmu, lalu coba lagi.',
                });
            }
        },
        [],
    );

    return { state, run, running: state.kind === 'running' };
}
