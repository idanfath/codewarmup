import { Link } from '@inertiajs/react';

import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

/** A row of pill links where one is the current choice (period, filter). */
export function SegmentedLinks({
    items,
    label,
}: {
    items: { label: string; href: RouteDefinition<'get'>; active: boolean }[];
    label: string;
}) {
    return (
        <nav
            aria-label={label}
            className="flex w-fit max-w-full flex-wrap gap-1 rounded-full border bg-card p-1"
        >
            {items.map((item) => (
                <Link
                    key={item.label}
                    href={item.href}
                    preserveScroll
                    aria-current={item.active ? 'page' : undefined}
                    className={cn(
                        'rounded-full px-3 py-1 text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        item.active
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                    )}
                >
                    {item.label}
                </Link>
            ))}
        </nav>
    );
}
