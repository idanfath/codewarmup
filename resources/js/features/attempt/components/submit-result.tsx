import { TestChip } from '@/components/brand/test-chip';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

import { chipStatus } from '../lib/verdicts';
import type { SubmitSummary } from '../types';
import { TestDetail } from './test-detail';

/** "Hasil submit: 6 dari 8 test lolos", a chip per test and the first failure. */
export function SubmitResult({
    submit,
    showBar = false,
}: {
    submit: SubmitSummary;
    showBar?: boolean;
}) {
    const failure = submit.firstFailure;

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col gap-3">
                <div className="flex items-start justify-between gap-3">
                    <div className="flex flex-col gap-0.5">
                        <span className="text-xs font-semibold text-muted-foreground">
                            Submit #{submit.number}
                        </span>
                        <h3 className="font-heading text-lg font-bold">
                            {submit.passed} dari {submit.total} test lolos
                        </h3>
                    </div>
                    <Badge
                        variant={
                            submit.passed === submit.total
                                ? 'success'
                                : 'destructive'
                        }
                    >
                        {submit.passed === submit.total
                            ? 'Lolos'
                            : 'Belum lolos'}
                    </Badge>
                </div>
                {showBar && (
                    <div className="flex gap-1" aria-hidden="true">
                        {submit.verdicts.map((verdict, i) => (
                            <span
                                key={i}
                                className={cn(
                                    'h-1.5 flex-1 rounded-full',
                                    verdict === 'passed'
                                        ? 'bg-success'
                                        : 'bg-destructive',
                                )}
                            />
                        ))}
                    </div>
                )}
                <div className="flex flex-wrap gap-2">
                    {submit.verdicts.map((verdict, i) => (
                        <TestChip
                            key={i}
                            index={i + 1}
                            status={chipStatus(verdict)}
                        />
                    ))}
                </div>
            </div>
            {failure && (
                <TestDetail
                    test={failure}
                    title={`Test #${failure.position} belum lolos`}
                />
            )}
        </div>
    );
}
