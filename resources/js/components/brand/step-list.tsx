import { Check } from 'lucide-react';
import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

type StepStatus = 'done' | 'active' | 'running' | 'pending';

type StepRowProps = {
    title: string;
    description?: string;
    status: StepStatus;
    badge?: ReactNode;
    children?: ReactNode;
};

function StepMarker({ status }: { status: StepStatus }) {
    if (status === 'done') {
        return (
            <span className="grid size-6 place-items-center rounded-full bg-success-soft text-success">
                <Check className="size-3.5" aria-hidden="true" />
            </span>
        );
    }

    if (status === 'active') {
        return (
            <span className="grid size-6 place-items-center rounded-full bg-accent">
                <span className="size-2 rounded-full bg-primary" />
            </span>
        );
    }

    if (status === 'running') {
        return (
            <span className="grid size-6 place-items-center">
                <span className="size-5 animate-spin rounded-full border-2 border-dashed border-primary" />
            </span>
        );
    }

    return <span className="block size-6 rounded-full border bg-card" />;
}

const statusText = {
    done: 'selesai',
    active: 'menunggu',
    running: 'berjalan',
    pending: 'belum mulai',
};

function StepRow({
    title,
    description,
    status,
    badge,
    children,
}: StepRowProps) {
    return (
        <li className="flex items-start gap-3">
            <span className="mt-0.5 shrink-0">
                <StepMarker status={status} />
            </span>
            <div className="min-w-0 flex-1">
                <p
                    className={cn(
                        'text-sm font-semibold',
                        status === 'pending' &&
                            'font-medium text-muted-foreground',
                        status === 'running' && 'shimmer',
                    )}
                >
                    {title}
                    <span className="sr-only"> ({statusText[status]})</span>
                </p>
                {description && (
                    <p className="text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
                {children}
            </div>
            {badge ? (
                <Badge variant="accent" className="shrink-0">
                    {badge}
                </Badge>
            ) : null}
        </li>
    );
}

function StepList({ className, ...props }: React.ComponentProps<'ol'>) {
    return <ol className={cn('flex flex-col gap-5', className)} {...props} />;
}

export { StepList, StepRow };
export type { StepStatus };
