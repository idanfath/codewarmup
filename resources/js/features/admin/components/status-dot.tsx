import { cn } from '@/lib/utils';

/** Green when a part works, red when it is down. */
export function StatusDot({
    ok,
    className,
}: {
    ok: boolean;
    className?: string;
}) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'inline-block size-2.5 shrink-0 rounded-full',
                ok
                    ? 'bg-success shadow-[0_0_0_3px] shadow-success/20'
                    : 'bg-destructive shadow-[0_0_0_3px] shadow-destructive/20',
                className,
            )}
        />
    );
}
