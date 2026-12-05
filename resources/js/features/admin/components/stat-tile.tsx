import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

/** One number with its label, and an optional line under it. */
export function StatTile({
    label,
    value,
    hint,
    className,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex min-w-0 flex-col gap-1 rounded-2xl border bg-card p-4',
                className,
            )}
        >
            <span className="text-xs font-medium text-muted-foreground">
                {label}
            </span>
            <span className="truncate font-heading text-2xl font-bold tracking-tight tabular-nums">
                {value}
            </span>
            {hint ? (
                <span className="text-xs text-muted-foreground">{hint}</span>
            ) : null}
        </div>
    );
}
