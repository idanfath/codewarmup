import { CircleAlert } from 'lucide-react';

import { Spinner } from '@/components/ui/spinner';

import type { SampleRunState } from '../hooks/use-sample-run';
import { TestDetail } from './test-detail';

/** Result of Jalankan: each sample with its verdict. Not a submit. */
export function SampleResults({ state }: { state: SampleRunState }) {
    if (state.kind === 'running') {
        return (
            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                <Spinner /> Menjalankan contoh…
            </p>
        );
    }

    if (state.kind === 'error') {
        return (
            <p className="flex items-start gap-2 text-sm text-destructive">
                <CircleAlert
                    className="mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                {state.message}
            </p>
        );
    }

    if (state.kind === 'idle') {
        return null;
    }

    const passed = state.results.filter((r) => r.verdict === 'passed').length;

    return (
        <div className="flex flex-col gap-3">
            <p className="text-sm">
                <span className="font-semibold">
                    Contoh: {passed} dari {state.results.length} cocok.
                </span>{' '}
                <span className="text-muted-foreground">
                    Jalankan tidak dinilai; Submit menguji semua test.
                </span>
            </p>
            {state.results.map((result, i) => (
                <TestDetail
                    key={result.position}
                    test={result}
                    title={`Contoh ${i + 1}`}
                />
            ))}
        </div>
    );
}
