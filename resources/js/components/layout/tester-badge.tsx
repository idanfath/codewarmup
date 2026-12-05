import { Sparkles } from 'lucide-react';

import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import type { User } from '@/types/auth';

/**
 * Shown while an admin has put the account in tester (demo) mode. The
 * tooltip says what that means and until when.
 */
function TesterBadge({
    user,
    className,
}: {
    user: Pick<User, 'tester_active' | 'tester_until'>;
    className?: string;
}) {
    if (!user.tester_active) {
        return null;
    }

    const until = user.tester_until
        ? `sampai ${formatDate(user.tester_until, 'd MMMM yyyy')}`
        : 'tanpa batas waktu';

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span
                    tabIndex={0}
                    aria-label={`Mode penguji aktif ${until}`}
                    className={cn(
                        'relative inline-flex h-6 shrink-0 items-center gap-1 overflow-hidden rounded-full border border-primary/30 bg-accent px-2 text-xs font-semibold text-ember-text outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        className,
                    )}
                >
                    <Sparkles
                        className="size-3 motion-safe:animate-pulse"
                        aria-hidden="true"
                    />
                    Penguji
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-0 bg-[linear-gradient(110deg,transparent_35%,rgb(255_255_255/0.55)_50%,transparent_65%)] bg-size-[250%_100%] motion-safe:animate-tester-shine dark:bg-[linear-gradient(110deg,transparent_35%,rgb(255_255_255/0.18)_50%,transparent_65%)]"
                    />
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
