import { Deferred, router } from '@inertiajs/react';
import { RefreshCw, RotateCcw, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';

import { AppPage, AppPageCard } from '@/components/layout/app-page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { SectionSkeleton } from '@/features/admin/components/section-skeleton';
import { StatusDot } from '@/features/admin/components/status-dot';
import { SystemSummaryList } from '@/features/admin/components/system-summary-list';
import { formatBytes, formatNumber } from '@/features/admin/lib/format';
import type { SystemDetails } from '@/features/admin/types';
import { useConfirm } from '@/hooks/use-confirm';
import AppLayout from '@/layout/AppLayout';
import { formatAgo } from '@/lib/date';
import admin from '@/routes/admin';

function SystemSections({ status }: { status: SystemDetails }) {
    const [confirm, confirmDialog] = useConfirm();

    const retry = (uuid: string) =>
        router.post(
            admin.system.failedJobs.retry.url(uuid),
            {},
            { preserveScroll: true },
        );

    const forget = (uuid: string) =>
        confirm({
            title: 'Hapus job gagal ini?',
            description: 'Job tidak dijalankan lagi dan catatannya hilang.',
            confirmLabel: 'Hapus',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: () =>
                router.delete(admin.system.failedJobs.forget.url(uuid), {
                    preserveScroll: true,
                }),
        });

    return (
        <>
            <div className="grid gap-6 lg:grid-cols-2">
                <AppPageCard title="Inti" className="flex flex-col gap-4">
                    <SystemSummaryList system={status} />
                    {Object.keys(status.queue.byQueue).length > 0 && (
                        <div className="flex flex-wrap gap-1.5">
                            {Object.entries(status.queue.byQueue).map(
                                ([queue, total]) => (
                                    <Badge
                                        key={queue}
                                        variant="neutral"
                                        size="sm"
                                    >
                                        {queue}: {total}
                                    </Badge>
                                ),
                            )}
                        </div>
                    )}
                </AppPageCard>
                <AppPageCard
                    title="Layanan luar"
                    className="flex flex-col gap-4"
                >
                    <ul className="flex flex-col divide-y">
                        {status.services.map((service) => (
                            <li
                                key={service.name}
                                className="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
                            >
                                <StatusDot ok={service.ok} />
                                <span className="text-sm font-medium">
                                    {service.name}
                                </span>
                                <span className="ml-auto text-right text-xs text-muted-foreground">
                                    {service.detail}
                                </span>
                            </li>
                        ))}
                    </ul>
                </AppPageCard>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <AppPageCard
                    title="Bahasa di code runner"
                    className="flex flex-col gap-4"
                >
                    {status.piston.runtimes.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Piston tidak bisa dihubungi.
                        </p>
                    ) : (
                        <div className="flex flex-wrap gap-1.5">
                            {status.piston.runtimes.map((runtime) => (
                                <Badge
                                    key={runtime}
                                    variant="outline"
                                    className="font-mono"
                                >
                                    {runtime}
                                </Badge>
                            ))}
                        </div>
                    )}
                </AppPageCard>
                <AppPageCard
                    title="Penyimpanan"
                    className="flex flex-col gap-2"
                >
                    <p className="text-sm">
                        <span className="font-heading text-2xl font-bold">
                            {formatBytes(status.storage.materialBytes)}
                        </span>
                        <span className="text-muted-foreground">
                            {' '}
                            dari {formatNumber(status.storage.materials)} file
                            materi
                        </span>
                    </p>
                </AppPageCard>
            </div>

            <AppPageCard
                title={`Job gagal (${formatNumber(status.queue.failed)})`}
                description="Hanya baris pertama error yang ditampilkan. Rincian lengkap ada di tabel failed_jobs dan log server."
                className="flex flex-col gap-4"
            >
                {status.failedJobs.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Tidak ada job gagal.
                    </p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Job</TableHead>
                                <TableHead>Error</TableHead>
                                <TableHead>Waktu</TableHead>
                                <TableHead className="text-right" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {status.failedJobs.map((job) => (
                                <TableRow key={job.uuid}>
                                    <TableCell>
                                        <span className="font-medium">
                                            {job.job}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {job.queue}
                                        </span>
                                    </TableCell>
                                    <TableCell className="max-w-md text-xs whitespace-normal text-muted-foreground">
                                        {job.error}
                                    </TableCell>
                                    <TableCell className="text-xs text-muted-foreground">
                                        {formatAgo(job.failedAt)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                title="Jalankan lagi"
                                                onClick={() => retry(job.uuid)}
                                            >
                                                <RotateCcw aria-hidden="true" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                title="Hapus"
                                                onClick={() => forget(job.uuid)}
                                            >
                                                <Trash2 aria-hidden="true" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </AppPageCard>
            {confirmDialog}
        </>
    );
}

const AdminSystem: InertiaPageWithLayout<{ status?: SystemDetails }> = ({
    status,
}) => (
    <AppPage
        title="Sistem"
        description="Code runner, antrean, scheduler dan layanan yang dipakai CodeWarmup."
    >
        <Button
            variant="outline"
            size="sm"
            className="self-start"
            onClick={() => router.reload({ only: ['status'] })}
        >
            <RefreshCw aria-hidden="true" />
            Cek ulang
        </Button>
        <Deferred
            data="status"
            fallback={
                <div className="grid gap-6 lg:grid-cols-2">
                    <AppPageCard>
                        <SectionSkeleton />
                    </AppPageCard>
                    <AppPageCard>
                        <SectionSkeleton rows={4} />
                    </AppPageCard>
                </div>
            }
        >
            {status ? <SystemSections status={status} /> : <span />}
        </Deferred>
    </AppPage>
);

AdminSystem.layout = (page: ReactNode) => (
    <AppLayout title="Sistem">{page}</AppLayout>
);

export default AdminSystem;
