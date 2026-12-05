import { router } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

import type { Paginated } from '../types';

/**
 * The paginator's URLs are absolute (built from APP_URL), so only the path
 * and query are kept and the visit stays on the origin the app runs on.
 */
function goTo(url: string) {
    const { pathname, search } = new URL(url, window.location.origin);

    router.visit(`${pathname}${search}`, { preserveScroll: false });
}

export function AdminPagination({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex items-center justify-between gap-3">
            <p className="font-mono text-xs text-muted-foreground">
                {page.from}–{page.to} dari {page.total}
            </p>
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!page.prev_page_url}
                    onClick={() => goTo(page.prev_page_url!)}
                >
                    Sebelumnya
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!page.next_page_url}
                    onClick={() => goTo(page.next_page_url!)}
                >
                    Berikutnya
                </Button>
            </div>
        </div>
    );
}
