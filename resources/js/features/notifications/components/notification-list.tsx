import { InfiniteScroll } from '@inertiajs/react';

import type { InboxMessage, PaginatedInbox } from '../types';
import { NotificationEmpty } from './notification-empty';
import { NotificationItem } from './notification-item';

type NotificationListProps = {
  inbox: PaginatedInbox;
  isCompact: boolean;
  isDesktop: boolean;
  hasSearch: boolean;
  onOpen: (message: InboxMessage) => void;
  onMarkRead: (message: InboxMessage) => void;
  onDelete: (id: number) => void;
};

export function NotificationList({
  inbox,
  isCompact,
  isDesktop,
  hasSearch,
  onOpen,
  onMarkRead,
  onDelete,
}: NotificationListProps) {
  if (inbox.data.length === 0) {
    return <NotificationEmpty hasSearch={hasSearch} />;
  }

  const list = (
    <ul className="flex flex-col divide-y">
      {inbox.data.map((message) => (
        <NotificationItem
          key={message.id}
          message={message}
          isCompact={isCompact}
          onOpen={onOpen}
          onMarkRead={onMarkRead}
          onDelete={onDelete}
        />
      ))}
    </ul>
  );

  if (isDesktop) {
    return list;
  }

  return (
    <InfiniteScroll
      data="inbox"
      onlyNext
      preserveUrl
      loading={() => (
        <div className="py-4 text-center font-mono text-xs text-muted-foreground">
          Memuat…
        </div>
      )}
    >
      {list}
    </InfiniteScroll>
  );
}
