import type { LucideIcon } from 'lucide-react';

import { cn } from '@/lib/utils';

type ToggleBadgeProps = {
    pressed: boolean;
    onPressedChange: (pressed: boolean) => void;
    icon: LucideIcon;
    label: string;
    /** Shown on hover: what clicking does in each state. */
    onTitle: string;
    offTitle: string;
    className?: string;
};

/** A pill that switches an option on and off (filled ember when on). */
export function ToggleBadge({
    pressed,
    onPressedChange,
    icon: Icon,
    label,
    onTitle,
    offTitle,
    className,
}: ToggleBadgeProps) {
    return (
        <button
            type="button"
            aria-pressed={pressed}
            title={pressed ? onTitle : offTitle}
            onClick={() => onPressedChange(!pressed)}
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
                pressed
                    ? 'border-primary/40 bg-primary/10 text-ember-text'
                    : 'border-dashed border-border text-muted-foreground hover:text-foreground',
                className,
            )}
        >
            <Icon aria-hidden="true" className="size-3.5" />
            {label}
        </button>
    );
}
