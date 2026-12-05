import { router } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

import type { PaginatedInbox } from '../types';

type NotificationPaginationProps = {
    inbox: PaginatedInbox;
};

/**
 * The paginator's URLs are absolute (built from APP_URL), so only the path
 * and query are kept: the visit then stays on the origin the app runs on.
 * The inbox is a scroll prop that merges pages; a page button replaces it.
 */
function goTo(url: string) {
    const { pathname, search } = new URL(url, window.location.origin);

    router.visit(`${pathname}${search}`, {
        only: ['inbox'],
        reset: ['inbox'],
    });
}

export function NotificationPagination({ inbox }: NotificationPaginationProps) {
    if (inbox.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex items-center justify-between gap-3 border-t px-6 py-4">
            <p className="font-mono text-xs text-muted-foreground">
                Halaman {inbox.current_page} dari {inbox.last_page},{' '}
                {inbox.total} total
            </p>
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!inbox.prev_page_url}
                    onClick={() => goTo(inbox.prev_page_url!)}
                >
                    Sebelumnya
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!inbox.next_page_url}
                    onClick={() => goTo(inbox.next_page_url!)}
                >
                    Berikutnya
                </Button>
            </div>
        </div>
    );
}
