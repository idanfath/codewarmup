import { Link } from '@inertiajs/react';
import { CheckCheck, ExternalLink, Trash2 } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatAgo } from '@/lib/date';
import { cn, isInternalActionUrl, toInertiaHref } from '@/lib/utils';
import { getNotificationCategoryLabel } from '@/types/enum';

import type { InboxMessage } from '../types';

type NotificationItemProps = {
  message: InboxMessage;
  isCompact: boolean;
  onOpen: (message: InboxMessage) => void;
  onMarkRead: (message: InboxMessage) => void;
  onDelete: (id: number) => void;
};

function IconAction({
  label,
  onClick,
  children,
  className,
}: {
  label: string;
  onClick: () => void;
  children: React.ReactNode;
  className?: string;
}) {
  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <Button
          type="button"
          variant="ghost"
          size="icon-sm"
          aria-label={label}
          className={cn('text-muted-foreground', className)}
          onClick={onClick}
        >
          {children}
        </Button>
      </TooltipTrigger>
      <TooltipContent>{label}</TooltipContent>
    </Tooltip>
  );
}

export function NotificationItem({
  message,
  isCompact,
  onOpen,
  onMarkRead,
  onDelete,
}: NotificationItemProps) {
  const isUnread = !message.read_at;
  const actionUrl = message.action_url;

  return (
    <li
      className={cn(
        'flex cursor-pointer items-start gap-3 px-4 transition-colors hover:bg-muted md:px-6',
        isCompact ? 'py-2.5' : 'py-4',
      )}
      onClick={() => onOpen(message)}
    >
      <span className="mt-1.5 grid size-2 shrink-0 place-items-center">
        {isUnread && (
          <span
            role="img"
            aria-label="Belum dibaca"
            className="size-2 rounded-full bg-ember"
          />
        )}
      </span>

      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
          <p
            className={cn(
              'line-clamp-1 text-sm',
              isUnread ? 'font-semibold' : 'font-medium text-muted-foreground',
            )}
          >
            {message.title}
          </p>
          <Badge variant="neutral" className="h-5 px-2 text-[11px]">
            {getNotificationCategoryLabel(message.category)}
          </Badge>
        </div>
        {!isCompact && (
          <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
            {message.body ?? 'Tidak ada detail pesan.'}
          </p>
        )}
        <time
          dateTime={message.created_at}
          className="mt-1 block font-mono text-xs text-muted-foreground md:hidden"
        >
          {formatAgo(message.created_at)}
        </time>
      </div>

      <time
        dateTime={message.created_at}
        className="mt-0.5 hidden w-32 shrink-0 text-right whitespace-nowrap font-mono text-xs text-muted-foreground md:block"
      >
        {formatAgo(message.created_at)}
      </time>

      <div
        className="flex shrink-0 items-center gap-0.5 self-center"
        onClick={(event) => event.stopPropagation()}
      >
        {actionUrl && (
          <Tooltip>
            <TooltipTrigger asChild>
              <Button
                asChild
                variant="ghost"
                size="icon-sm"
                className="text-muted-foreground"
              >
                {isInternalActionUrl(actionUrl) ? (
                  <Link
                    href={toInertiaHref(actionUrl)}
                    aria-label={message.action_label ?? 'Buka'}
                  >
                    <ExternalLink aria-hidden="true" />
                  </Link>
                ) : (
                  <a
                    href={actionUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={message.action_label ?? 'Buka'}
                  >
                    <ExternalLink aria-hidden="true" />
                  </a>
                )}
              </Button>
            </TooltipTrigger>
            <TooltipContent>{message.action_label ?? 'Buka'}</TooltipContent>
          </Tooltip>
        )}
        {isUnread && (
          <IconAction label="Tandai dibaca" onClick={() => onMarkRead(message)}>
            <CheckCheck aria-hidden="true" />
          </IconAction>
        )}
        <IconAction
          label="Hapus"
          onClick={() => onDelete(message.id)}
          className="hover:text-destructive"
        >
          <Trash2 aria-hidden="true" />
        </IconAction>
      </div>
    </li>
  );
}
