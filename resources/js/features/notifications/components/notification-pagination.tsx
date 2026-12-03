import { router } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

import type { PaginatedInbox } from '../types';

type NotificationPaginationProps = {
  inbox: PaginatedInbox;
};

export function NotificationPagination({ inbox }: NotificationPaginationProps) {
  if (inbox.last_page <= 1) {
    return null;
  }

  return (
    <div className="flex items-center justify-between gap-3 border-t px-6 py-4">
      <p className="font-mono text-xs text-muted-foreground">
        Halaman {inbox.current_page} dari {inbox.last_page}, {inbox.total} total
      </p>
      <div className="flex gap-2">
        <Button
          variant="outline"
          size="sm"
          disabled={!inbox.prev_page_url}
          onClick={() =>
            router.visit(inbox.prev_page_url!, { preserveScroll: true })
          }
        >
          Sebelumnya
        </Button>
        <Button
          variant="outline"
          size="sm"
          disabled={!inbox.next_page_url}
          onClick={() =>
            router.visit(inbox.next_page_url!, { preserveScroll: true })
          }
        >
          Berikutnya
        </Button>
      </div>
    </div>
  );
}
