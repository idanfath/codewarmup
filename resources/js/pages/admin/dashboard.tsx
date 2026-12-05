import { Deferred, Link } from '@inertiajs/react';
import { ArrowRight, ShieldAlert } from 'lucide-react';
import type { ReactNode } from 'react';

import { AppPage, AppPageCard } from '@/components/layout/app-page';
import { Button } from '@/components/ui/button';
import { CostChart } from '@/features/admin/components/cost-chart';
import { SectionSkeleton } from '@/features/admin/components/section-skeleton';
import { StatTile } from '@/features/admin/components/stat-tile';
import { SystemSummaryList } from '@/features/admin/components/system-summary-list';
import {
    formatDuration,
    formatNumber,
    formatUsd,
} from '@/features/admin/lib/format';
import type { AdminOverview, SystemSummary } from '@/features/admin/types';
import AppLayout from '@/layout/AppLayout';
import admin from '@/routes/admin';

type AdminDashboardProps = AdminOverview & {
    system?: SystemSummary;
    openModerationCases: number;
};

function CountTable({
    rows,
}: {
    rows: { label: string; today: ReactNode; week: ReactNode }[];
}) {
    return (
        <table className="w-full text-sm">
            <thead>
                <tr className="text-xs text-muted-foreground">
                    <th className="pb-2 text-left font-medium" />
                    <th className="pb-2 text-right font-medium">Hari ini</th>
                    <th className="pb-2 text-right font-medium">7 hari</th>
                </tr>
            </thead>
            <tbody className="divide-y">
                {rows.map((row) => (
                    <tr key={row.label}>
                        <td className="py-2 text-muted-foreground">
                            {row.label}
                        </td>
                        <td className="py-2 text-right font-semibold tabular-nums">
                            {row.today}
                        </td>
                        <td className="py-2 text-right font-semibold tabular-nums">
                            {row.week}
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

const AdminDashboard: InertiaPageWithLayout<AdminDashboardProps> = ({
    users,
    generations,
    attempts,
    reviewQuestions,
    cost,
    system,
    openModerationCases,
}) => {
    const seconds = (value: number | null) =>
        value === null ? '–' : formatDuration(value);

    return (
        <AppPage
            title="Ringkasan"
            description="Keadaan CodeWarmup hari ini dan 7 hari terakhir."
        >
            {openModerationCases > 0 && (
                <Link
                    href={admin.moderation.index()}
                    className="flex items-center gap-3 rounded-2xl border border-warning/30 bg-warning-soft px-4 py-3 text-sm text-warning hover:bg-warning-soft/80"
                >
                    <ShieldAlert
                        className="size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <span className="font-medium">
                        {openModerationCases} kasus moderasi belum ditinjau
                    </span>
                    <ArrowRight className="ml-auto size-4" aria-hidden="true" />
                </Link>
            )}

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatTile
                    label="Pengguna"
                    value={formatNumber(users.total)}
                    hint={`+${formatNumber(users.newThisWeek)} minggu ini`}
                />
                <StatTile
                    label="Aktif hari ini"
                    value={formatNumber(users.activeToday)}
                    hint={`${formatNumber(users.activeThisWeek)} dalam 7 hari`}
                />
                <StatTile
                    label="Biaya AI hari ini"
                    value={formatUsd(cost.today)}
                    hint={`${formatUsd(cost.month)} bulan ini`}
                />
                <StatTile
                    label="Penguji · Diblokir"
                    value={`${formatNumber(users.testers)} · ${formatNumber(users.banned)}`}
                    hint="Akun dengan status khusus"
                />
            </div>

            <AppPageCard
                title="Biaya AI per hari"
                description="Perkiraan dari harga resmi, 14 hari terakhir."
                className="flex flex-col gap-5"
            >
                <CostChart days={cost.daily} />
                <Button
                    asChild
                    variant="outline"
                    size="sm"
                    className="self-start"
                >
                    <Link href={admin.usage()}>
                        Rincian pemakaian
                        <ArrowRight aria-hidden="true" />
                    </Link>
                </Button>
            </AppPageCard>

            <div className="grid gap-6 lg:grid-cols-3">
                <AppPageCard
                    title="Generate soal"
                    className="flex flex-col gap-4 lg:col-span-1"
                >
                    <CountTable
                        rows={[
                            {
                                label: 'Dimulai',
                                today: generations.today.started,
                                week: generations.week.started,
                            },
                            {
                                label: 'Berhasil',
                                today: generations.today.succeeded,
                                week: generations.week.succeeded,
                            },
                            {
                                label: 'Gagal',
                                today: generations.today.failed,
                                week: generations.week.failed,
                            },
                            {
                                label: 'Ditolak AI',
                                today: generations.today.declined,
                                week: generations.week.declined,
                            },
                            {
                                label: 'Rata-rata waktu',
                                today: seconds(
                                    generations.today.averageSeconds,
                                ),
                                week: seconds(generations.week.averageSeconds),
                            },
                        ]}
                    />
                </AppPageCard>
                <AppPageCard title="Attempt" className="flex flex-col gap-4">
                    <CountTable
                        rows={[
                            {
                                label: 'Dimulai',
                                today: attempts.today.started,
                                week: attempts.week.started,
                            },
                            {
                                label: 'Selesai',
                                today: attempts.today.finished,
                                week: attempts.week.finished,
                            },
                            {
                                label: 'Lulus semua tes',
                                today: attempts.today.passed,
                                week: attempts.week.passed,
                            },
                            {
                                label: 'Pertanyaan review',
                                today: reviewQuestions.today,
                                week: reviewQuestions.week,
                            },
                        ]}
                    />
                </AppPageCard>
                <AppPageCard
                    title="Status sistem"
                    className="flex flex-col gap-4"
                >
                    <Deferred data="system" fallback={<SectionSkeleton />}>
                        {system ? (
                            <SystemSummaryList system={system} />
                        ) : (
                            <span />
                        )}
                    </Deferred>
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="mt-auto self-start"
                    >
                        <Link href={admin.system()}>
                            Buka halaman sistem
                            <ArrowRight aria-hidden="true" />
                        </Link>
                    </Button>
                </AppPageCard>
            </div>
        </AppPage>
    );
};

AdminDashboard.layout = (page: ReactNode) => (
    <AppLayout title="Ringkasan">{page}</AppLayout>
);

export default AdminDashboard;
