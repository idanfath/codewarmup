import { Sparkles } from 'lucide-react';
import { useState } from 'react';

import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import type { User } from '@/types/auth';

function seenKey(until: string | null | undefined): string {
    return `tester-badge-seen:${until ?? 'open'}`;
}

function wasSeen(key: string): boolean {
    try {
        return window.localStorage.getItem(key) === '1';
    } catch {
        return false;
    }
}

/**
 * Shown on the dashboard while an admin has put the account in tester
 * (demo) mode. It wiggles and pulses to get noticed; once hovered or
 * focused it stops, and stays still on later visits for the same period.
 */
function TesterBadge({
    user,
    className,
}: {
    user: Pick<User, 'tester_active' | 'tester_until'>;
    className?: string;
}) {
    const key = seenKey(user.tester_until);
    const [seen, setSeen] = useState(() => wasSeen(key));

    if (!user.tester_active) {
        return null;
    }

    const until = user.tester_until
        ? `sampai ${formatDate(user.tester_until, 'd MMMM yyyy')}`
        : 'tanpa batas waktu';

    const markSeen = () => {
        if (seen) {
            return;
        }

        setSeen(true);

        try {
            window.localStorage.setItem(key, '1');
        } catch {
            // Storage may be blocked; the badge then animates again next visit.
        }
    };

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span
                    tabIndex={0}
                    aria-label={`Mode penguji aktif ${until}`}
                    onPointerEnter={markSeen}
                    onFocus={markSeen}
                    className={cn(
                        'relative inline-flex h-6 shrink-0 cursor-default items-center rounded-full bg-ember px-2.5 text-xs font-semibold text-primary-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        !seen && 'motion-safe:animate-tester-nudge',
                        className,
                    )}
                >
                    {!seen && (
                        <span
                            aria-hidden="true"
                            className="absolute inset-0 rounded-full bg-ember/50 motion-safe:animate-ping"
                        />
                    )}
                    <span className="relative inline-flex items-center gap-1">
                        <Sparkles className="size-3" aria-hidden="true" />
                        Penguji
                    </span>
                    {!seen && (
                        <span
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 overflow-hidden rounded-full"
                        >
                            <span className="absolute inset-0 bg-[linear-gradient(110deg,transparent_35%,rgb(255_255_255/0.5)_50%,transparent_65%)] bg-size-[250%_100%] motion-safe:animate-tester-shine" />
                        </span>
                    )}
                </span>
            </TooltipTrigger>
            <TooltipContent side="bottom" className="max-w-60 text-center">
                Mode penguji aktif {until}. Generate soal dan chat review tidak
                dibatasi kuota.
            </TooltipContent>
        </Tooltip>
    );
}

export { TesterBadge };
