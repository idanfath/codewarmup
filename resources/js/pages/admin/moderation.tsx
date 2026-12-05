import type { ReactNode } from 'react';

import { AppPage } from '@/components/layout/app-page';
import { AdminPagination } from '@/features/admin/components/admin-pagination';
import { ModerationCaseCard } from '@/features/admin/components/moderation-case-card';
import { SegmentedLinks } from '@/features/admin/components/segmented-links';
import type { ModerationCase, Paginated } from '@/features/admin/types';
import { useConfirm } from '@/hooks/use-confirm';
import AppLayout from '@/layout/AppLayout';
import admin from '@/routes/admin';

const AdminModeration: InertiaPageWithLayout<{
    cases: Paginated<ModerationCase>;
    show: 'open' | 'all';
    openCount: number;
    keepDays: number;
}> = ({ cases, show, openCount, keepDays }) => {
    const [confirm, confirmDialog] = useConfirm();

    return (
        <AppPage
            title="Moderasi"
            description={`Chat review yang diberi peringatan atau ditutup AI. Hanya salinan pesan di sekitar kejadian yang disimpan, lalu dihapus otomatis setelah ${keepDays} hari.`}
        >
            <SegmentedLinks
                label="Tampilkan"
                items={[
                    {
                        label: `Belum ditinjau (${openCount})`,
                        href: admin.moderation.index(),
                        active: show === 'open',
                    },
                    {
                        label: 'Semua',
                        href: admin.moderation.index({
                            query: { show: 'all' },
                        }),
                        active: show === 'all',
                    },
                ]}
            />

            {cases.data.length === 0 ? (
                <p className="rounded-3xl border bg-card px-6 py-12 text-center text-sm text-muted-foreground">
                    {show === 'open'
                        ? 'Tidak ada kasus yang perlu ditinjau.'
                        : 'Belum ada kasus moderasi.'}
                </p>
            ) : (
                <div className="flex flex-col gap-4">
                    {cases.data.map((item) => (
                        <ModerationCaseCard
                            key={item.id}
                            item={item}
                            confirm={confirm}
                        />
                    ))}
                </div>
            )}
            <AdminPagination page={cases} />
            {confirmDialog}
        </AppPage>
    );
};

AdminModeration.layout = (page: ReactNode) => (
    <AppLayout title="Moderasi">{page}</AppLayout>
);

export default AdminModeration;
