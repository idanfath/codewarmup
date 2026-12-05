import type { ReactNode } from 'react';

import { AppPage, AppPageCard } from '@/components/layout/app-page';
import { Badge } from '@/components/ui/badge';
import { SendNotificationForm } from '@/features/admin/components/send-notification-form';
import { formatNumber } from '@/features/admin/lib/format';
import type { SentNotification } from '@/features/admin/types';
import AppLayout from '@/layout/AppLayout';
import { formatDate } from '@/lib/date';

const AdminNotifications: InertiaPageWithLayout<{
    sent: SentNotification[];
    userCount: number;
}> = ({ sent, userCount }) => (
    <AppPage
        title="Kirim notifikasi"
        description="Pesan masuk ke halaman Notifikasi pengguna, langsung tanpa memuat ulang."
    >
        <AppPageCard className="flex flex-col gap-4">
            <SendNotificationForm userCount={userCount} />
        </AppPageCard>

        <AppPageCard
            title="Terkirim"
            description="30 notifikasi terakhir dari admin."
            className="flex flex-col gap-4"
        >
            {sent.length === 0 ? (
                <p className="py-4 text-sm text-muted-foreground">
                    Belum ada notifikasi yang dikirim.
                </p>
            ) : (
                <ul className="flex flex-col divide-y">
                    {sent.map((notification) => (
                        <li
                            key={notification.id}
                            className="flex flex-col gap-1 py-4 first:pt-0 last:pb-0"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-semibold">
                                    {notification.title}
                                </span>
                                <Badge variant="neutral" size="sm">
                                    {notification.target === 'users'
                                        ? 'Pengguna tertentu'
                                        : 'Semua pengguna'}
                                </Badge>
                            </div>
                            {notification.body && (
                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                    {notification.body}
                                </p>
                            )}
                            <p className="text-xs text-muted-foreground">
                                {formatDate(
                                    notification.sentAt,
                                    'd MMM yyyy, HH:mm',
                                )}
                                {notification.sender &&
                                    ` · oleh ${notification.sender}`}
                                {` · dibaca ${formatNumber(notification.read)} dari ${formatNumber(notification.recipients)}`}
                                {notification.actionUrl &&
                                    ` · tombol "${notification.actionLabel}" → ${notification.actionUrl}`}
                            </p>
                        </li>
                    ))}
                </ul>
            )}
        </AppPageCard>
    </AppPage>
);

AdminNotifications.layout = (page: ReactNode) => (
    <AppLayout title="Kirim notifikasi">{page}</AppLayout>
);

export default AdminNotifications;
