import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

type MobilePageBarProps = {
    title: string;
    backHref?: string;
    /** Right-hand slot, usually a `⋮` menu button. */
    actions?: ReactNode;
    className?: string;
};

/** Title bar for inner pages on mobile: back chevron, title, actions. */
function MobilePageBar({
    title,
    backHref,
    actions,
    className,
}: MobilePageBarProps) {
    return (
        <div
            className={cn(
                'flex h-14 items-center gap-2 bg-card px-2',
                className,
            )}
        >
            {backHref ? (
                <Link
                    href={backHref}
                    aria-label="Kembali"
                    className="grid size-10 shrink-0 place-items-center rounded-md text-foreground outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <ChevronLeft className="size-5" aria-hidden="true" />
                </Link>
            ) : (
                <span className="w-2 shrink-0" />
            )}
            <h1 className="min-w-0 flex-1 truncate font-heading text-base font-bold">
                {title}
            </h1>
            {actions ? (
                <div className="flex shrink-0 items-center">{actions}</div>
            ) : null}
        </div>
    );
}

export { MobilePageBar };
