import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { Card } from '@/components/ui/card';
import { useNotificationInbox } from '@/features/notifications/hooks/use-notification-inbox';
import { useMediaQuery } from '@/hooks/use-media-query';
import app from '@/routes/app';
import { NotificationDetailPanel } from './notification-detail-panel';
import { NotificationList } from './notification-list';
import { NotificationPagination } from './notification-pagination';
import { NotificationToastPreference } from './notification-toast-preference';
import { NotificationToolbar } from './notification-toolbar';

const BREAKPOINT_CROSS_DEBOUNCE_MS = 250;

export function NotificationInbox() {
    const isDesktop = useMediaQuery('(min-width: 768px)');
    const previousDesktop = useRef<boolean | null>(null);
    const {
        inbox,
        filters,
        selected,
        open,
        setOpen,
        closeDetail,
        isCompact,
        search,
        setSearch,
        filterByCategory,
        unreadCount,
        toggleCompact,
        openMessage,
        markRead,
        deleteMessage,
        markAllRead,
    } = useNotificationInbox();
    const filtersSearch = filters?.search ?? undefined;
    const filtersCategory = filters?.category ?? undefined;

    useEffect(() => {
        // useMediaQuery starts false until it has read the screen, so the first
        // value is read here directly; otherwise every desktop load would look
        // like a breakpoint cross and reload the inbox a second time.
        if (previousDesktop.current === null) {
            previousDesktop.current =
                window.matchMedia('(min-width: 768px)').matches;
        }

        if (previousDesktop.current === isDesktop) {
            return;
        }

        // Handle breakpoint cross
        const timer = window.setTimeout(() => {
            previousDesktop.current = isDesktop;
            closeDetail();

            router.get(
                app.notifications.url({
                    query: {
                        ...(filtersSearch ? { search: filtersSearch } : {}),
                        ...(filtersCategory
                            ? { category: filtersCategory }
                            : {}),
                    },
                }),
                {},
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['inbox', 'auth'],
                    reset: ['inbox'],
                },
            );
        }, BREAKPOINT_CROSS_DEBOUNCE_MS);

        return () => window.clearTimeout(timer);
    }, [isDesktop, filtersSearch, filtersCategory, closeDetail]);

    return (
        <div className="mx-auto flex w-full max-w-[860px] flex-col gap-6">
            <div className="flex flex-col gap-1">
                <h1 className="font-heading text-3xl font-bold tracking-tight max-md:text-2xl">
                    Notifikasi
                </h1>
                <p className="text-sm text-muted-foreground">
                    Kabar terbaru tentang soal dan akunmu.
                </p>
            </div>

            <NotificationToolbar
                search={search}
                onSearchChange={setSearch}
                category={filtersCategory}
                onCategoryChange={filterByCategory}
                isCompact={isCompact}
                unreadCount={unreadCount}
                onToggleCompact={toggleCompact}
                onMarkAllRead={markAllRead}
            />

            <Card className="gap-0 overflow-hidden p-0">
                <NotificationList
                    inbox={inbox}
                    isCompact={isCompact}
                    isDesktop={isDesktop}
                    hasSearch={Boolean(filters?.search)}
                    onOpen={openMessage}
                    onMarkRead={markRead}
                    onDelete={deleteMessage}
                />
                {isDesktop && <NotificationPagination inbox={inbox} />}
            </Card>

            <NotificationToastPreference />

            <NotificationDetailPanel
                open={open}
                onOpenChange={setOpen}
                selected={selected}
                isDesktop={isDesktop}
                onDelete={deleteMessage}
            />
        </div>
    );
}
