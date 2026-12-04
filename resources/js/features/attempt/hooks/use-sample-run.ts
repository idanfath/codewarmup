import { useCallback, useRef, useState } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { jsonHeaders } from '@/lib/http';
import attempts from '@/routes/app/attempts';

import type { TestDetail } from '../types';

export type SampleResult = TestDetail & { time_ms: number | null };

export type SampleRunState =
    | { kind: 'idle' }
    | { kind: 'running' }
    | { kind: 'done'; results: SampleResult[] }
    | { kind: 'error'; message: string };

/** Jalankan on the samples: verdicts only, nothing is stored (F-07). */
export function useSampleRun(attemptId: number) {
    const [state, setState] = useState<SampleRunState>({ kind: 'idle' });
    const abortRef = useRef<AbortController | null>(null);

    const run = useCallback(
        async (language: LanguageId, code: string) => {
            abortRef.current?.abort();
            const controller = new AbortController();
            abortRef.current = controller;
            setState({ kind: 'running' });

            try {
                const response = await fetch(attempts.run.url(attemptId), {
                    method: 'POST',
                    credentials: 'same-origin',
                    signal: controller.signal,
                    headers: {
                        ...jsonHeaders(),
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ language, code }),
                });
                const data = (await response.json().catch(() => ({}))) as {
                    results?: SampleResult[];
                    message?: string;
                    errors?: Record<string, string[]>;
                };

                if (!response.ok || !data.results) {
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

                setState({ kind: 'done', results: data.results });
            } catch (error) {
                if ((error as Error).name !== 'AbortError') {
                    setState({
                        kind: 'error',
                        message:
                            'Koneksi terputus. Periksa internetmu, lalu coba lagi.',
                    });
                }
            }
        },
        [attemptId],
    );

    return { state, run, running: state.kind === 'running' };
}
