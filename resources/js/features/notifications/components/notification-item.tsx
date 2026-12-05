import { Link } from '@inertiajs/react';
import { ArrowRight, CheckCheck, ExternalLink, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatAgo } from '@/lib/date';
import { cn, isInternalActionUrl, toInertiaHref } from '@/lib/utils';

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

    const actionLabel = message.action_label ?? 'Buka';

    return (
        <li
            className={cn(
                'group flex cursor-pointer items-start gap-3 px-4 transition-colors hover:bg-muted/60 md:px-6',
                isCompact ? 'py-3' : 'py-4',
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
                <div className="flex flex-col gap-0.5 md:flex-row md:items-baseline md:justify-between md:gap-3">
                    <p
                        className={cn(
                            'line-clamp-2 text-sm md:line-clamp-1',
                            isUnread ? 'font-semibold' : 'font-medium',
                        )}
                    >
                        {message.title}
                    </p>
                    <time
                        dateTime={message.created_at}
                        className="shrink-0 text-xs whitespace-nowrap text-muted-foreground"
                    >
                        {formatAgo(message.created_at)}
                    </time>
                </div>
                {!isCompact && message.body && (
                    <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                        {message.body}
                    </p>
                )}

                <div
                    className="mt-2 flex items-center justify-between gap-2"
                    onClick={(event) => event.stopPropagation()}
                >
                    {actionUrl ? (
                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="h-7 px-2.5"
                        >
                            {isInternalActionUrl(actionUrl) ? (
                                <Link href={toInertiaHref(actionUrl)}>
                                    {actionLabel}
                                    <ArrowRight aria-hidden="true" />
                                </Link>
                            ) : (
                                <a
                                    href={actionUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    {actionLabel}
                                    <ExternalLink aria-hidden="true" />
                                </a>
                            )}
                        </Button>
                    ) : (
                        <span />
                    )}
                    <div className="flex items-center gap-0.5 transition-opacity md:opacity-0 md:group-focus-within:opacity-100 md:group-hover:opacity-100">
                        {isUnread && (
                            <IconAction
                                label="Tandai dibaca"
                                onClick={() => onMarkRead(message)}
                            >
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
                </div>
            </div>
        </li>
    );
}
