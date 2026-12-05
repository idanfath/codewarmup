import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppPage, AppPageCard } from '@/components/layout/app-page';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { CostChart } from '@/features/admin/components/cost-chart';
import { SegmentedLinks } from '@/features/admin/components/segmented-links';
import { StatTile } from '@/features/admin/components/stat-tile';
import {
    formatDuration,
    formatNumber,
    formatTokens,
    formatUsd,
} from '@/features/admin/lib/format';
import type { AiUsage } from '@/features/admin/types';
import AppLayout from '@/layout/AppLayout';
import admin from '@/routes/admin';

function Empty() {
    return (
        <p className="py-6 text-center text-sm text-muted-foreground">
            Belum ada pemakaian di periode ini.
        </p>
    );
}

const AdminUsage: InertiaPageWithLayout<{
    usage: AiUsage;
    periods: number[];
}> = ({ usage, periods }) => {
    const { totals } = usage;

    return (
        <AppPage
            title="Pemakaian AI"
            description="Token, pencarian web, suara dan halaman materi yang dipakai, dengan perkiraan biaya dari harga resmi. Tagihan sebenarnya bisa sedikit beda."
        >
            <SegmentedLinks
                label="Periode"
                items={periods.map((days) => ({
                    label: `${days} hari`,
                    href: admin.usage({ query: { days } }),
                    active: days === usage.days,
                }))}
            />

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatTile
                    label="Perkiraan biaya"
                    value={formatUsd(totals.cost)}
                    hint={`${formatUsd(totals.testerCost)} dari akun penguji`}
                />
                <StatTile
                    label="Panggilan AI"
                    value={formatNumber(totals.calls)}
                />
                <StatTile
                    label="Token input"
                    value={formatTokens(totals.inputTokens)}
                    hint={`${formatTokens(totals.cachedTokens)} dari cache`}
                />
                <StatTile
                    label="Token output"
                    value={formatTokens(totals.outputTokens)}
                    hint={`${formatTokens(totals.thinkingTokens)} untuk berpikir`}
                />
                <StatTile
                    label="Pencarian web"
                    value={formatNumber(totals.webSearches)}
                />
                <StatTile
                    label="Input suara"
                    value={formatDuration(totals.audioSeconds)}
                />
                <StatTile
                    label="Halaman materi dibaca"
                    value={formatNumber(totals.pages)}
                />
            </div>

            <AppPageCard title="Biaya per hari" className="flex flex-col gap-5">
                <CostChart days={usage.daily} />
            </AppPageCard>

            <AppPageCard title="Per fitur" className="flex flex-col gap-3">
                {usage.byFeature.length === 0 ? (
                    <Empty />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fitur</TableHead>
                                <TableHead className="text-right">
                                    Panggilan
                                </TableHead>
                                <TableHead className="text-right">
                                    Input
                                </TableHead>
                                <TableHead className="text-right">
                                    Output
                                </TableHead>
                                <TableHead className="text-right">
                                    Biaya
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {usage.byFeature.map((row) => (
                                <TableRow key={row.feature}>
                                    <TableCell className="font-medium">
                                        {row.label}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatNumber(row.calls)}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatTokens(row.inputTokens)}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatTokens(row.outputTokens)}
                                    </TableCell>
                                    <TableCell className="text-right font-semibold tabular-nums">
                                        {formatUsd(row.cost)}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </AppPageCard>

            <div className="grid gap-6 lg:grid-cols-2">
                <AppPageCard
                    title="Per model"
                    className="flex min-w-0 flex-col gap-3"
                >
                    {usage.byModel.length === 0 ? (
                        <Empty />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Model</TableHead>
                                    <TableHead className="text-right">
                                        Panggilan
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Biaya
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {usage.byModel.map((row) => (
                                    <TableRow key={row.model}>
                                        <TableCell className="font-mono text-xs">
                                            {row.model}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatNumber(row.calls)}
                                        </TableCell>
                                        <TableCell className="text-right font-semibold tabular-nums">
                                            {formatUsd(row.cost)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </AppPageCard>

                <AppPageCard
                    title="Pengguna dengan biaya terbesar"
                    className="flex min-w-0 flex-col gap-3"
                >
                    {usage.topUsers.length === 0 ? (
                        <Empty />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Pengguna</TableHead>
                                    <TableHead className="text-right">
                                        Panggilan
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Biaya
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {usage.topUsers.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell>
                                            <Link
                                                href={admin.users.show(row.id)}
                                                className="flex flex-col hover:underline"
                                            >
                                                <span className="flex items-center gap-1.5 font-medium">
                                                    {row.name ??
                                                        'Akun terhapus'}
                                                    {row.tester && (
                                                        <Badge
                                                            variant="accent"
                                                            size="sm"
                                                        >
                                                            Penguji
                                                        </Badge>
                                                    )}
                                                </span>
                                                <span className="text-xs text-muted-foreground">
                                                    {row.email}
                                                </span>
                                            </Link>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatNumber(row.calls)}
                                        </TableCell>
                                        <TableCell className="text-right font-semibold tabular-nums">
                                            {formatUsd(row.cost)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </AppPageCard>
            </div>
        </AppPage>
    );
};

AdminUsage.layout = (page: ReactNode) => (
    <AppLayout title="Pemakaian AI">{page}</AppLayout>
);

export default AdminUsage;
