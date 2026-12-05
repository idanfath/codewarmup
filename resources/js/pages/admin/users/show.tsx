import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Ban, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';

import { AppPage, AppPageCard } from '@/components/layout/app-page';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { UserAvatar } from '@/components/ui/user-avatar';
import { EditUserForm } from '@/features/admin/components/edit-user-form';
import { StatTile } from '@/features/admin/components/stat-tile';
import { TesterForm } from '@/features/admin/components/tester-form';
import { UserBadges } from '@/features/admin/components/user-badges';
import {
    formatNumber,
    formatTokens,
    formatUsd,
} from '@/features/admin/lib/format';
import type { AdminUser, AdminUserStats } from '@/features/admin/types';
import { useConfirm } from '@/hooks/use-confirm';
import AppLayout from '@/layout/AppLayout';
import { formatAgo, formatDate } from '@/lib/date';
import admin from '@/routes/admin';

const AdminUserShow: InertiaPageWithLayout<{
    user: AdminUser;
    stats: AdminUserStats;
}> = ({ user, stats }) => {
    const [confirm, confirmDialog] = useConfirm();
    const manageable = user.role !== 'admin';

    const toggleBan = () =>
        confirm({
            title: user.banned
                ? `Buka blokir ${user.name}?`
                : `Blokir ${user.name}?`,
            description: user.banned
                ? 'Pengguna bisa masuk dan memakai CodeWarmup lagi.'
                : 'Pengguna langsung keluar dan tidak bisa masuk sampai blokirnya dibuka. Datanya tetap tersimpan.',
            confirmLabel: user.banned ? 'Buka blokir' : 'Blokir',
            cancelLabel: 'Batal',
            destructive: !user.banned,
            onConfirm: () =>
                new Promise<void>((resolve) =>
                    router.put(
                        admin.users.ban.url(user.id),
                        { banned: !user.banned },
                        { preserveScroll: true, onFinish: () => resolve() },
                    ),
                ),
        });

    const destroy = () =>
        confirm({
            title: `Hapus akun ${user.name}?`,
            description:
                'Semua soal, attempt, review dan file materinya ikut terhapus permanen. Tindakan ini tidak bisa dibatalkan.',
            confirmLabel: 'Hapus akun',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: () =>
                new Promise<void>((resolve) =>
                    router.delete(admin.users.destroy.url(user.id), {
                        onFinish: () => resolve(),
                    }),
                ),
        });

    return (
        <AppPage>
            <Link
                href={admin.users.index()}
                className="flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft className="size-4" aria-hidden="true" />
                Semua pengguna
            </Link>

            <div className="flex flex-wrap items-center gap-4">
                <UserAvatar
                    user={{ name: user.name, avatar_url: user.avatarUrl }}
                    className="size-16 text-xl"
                />
                <div className="flex min-w-0 flex-col gap-1">
                    <h1 className="font-heading text-2xl font-bold tracking-tight">
                        {user.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {user.email} · bergabung{' '}
                        {formatDate(user.joinedAt, 'd MMMM yyyy')}
                        {stats.lastActive && (
                            <> · aktif {formatAgo(stats.lastActive)}</>
                        )}
                    </p>
                    <UserBadges user={user} />
                </div>
            </div>

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatTile
                    label="Soal dibuat"
                    value={formatNumber(stats.generations)}
                    hint={`${formatNumber(stats.generationsFailed)} gagal · ${formatNumber(stats.problems)} soal tersimpan`}
                />
                <StatTile
                    label="Attempt"
                    value={formatNumber(stats.attempts)}
                    hint={`${formatNumber(stats.passed)} lulus · rata-rata skor ${stats.averageScore ?? '–'}`}
                />
                <StatTile
                    label="Pertanyaan review"
                    value={formatNumber(stats.reviewQuestions)}
                    hint={`${formatNumber(stats.warnings)} peringatan · ${formatNumber(stats.closedChats)} chat ditutup`}
                />
                <StatTile
                    label="Biaya AI"
                    value={formatUsd(stats.cost30d)}
                    hint={`30 hari · ${formatUsd(stats.costTotal)} total`}
                />
            </div>

            <AppPageCard
                title="Pemakaian AI per fitur"
                description="Angka saja; isi soal, kode dan chat tidak ditampilkan."
                className="flex flex-col gap-3"
            >
                {stats.byFeature.length === 0 ? (
                    <p className="py-4 text-sm text-muted-foreground">
                        Belum ada pemakaian.
                    </p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fitur</TableHead>
                                <TableHead className="text-right">
                                    Panggilan
                                </TableHead>
                                <TableHead className="text-right">
                                    Token
                                </TableHead>
                                <TableHead className="text-right">
                                    Biaya
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {stats.byFeature.map((row) => (
                                <TableRow key={row.label}>
                                    <TableCell className="font-medium">
                                        {row.label}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatNumber(row.calls)}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatTokens(row.tokens)}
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

            {manageable ? (
                <>
                    <div className="grid gap-6 lg:grid-cols-2">
                        <AppPageCard
                            title="Data akun"
                            className="flex flex-col gap-4"
                        >
                            <EditUserForm
                                key={`${user.name}|${user.email}|${user.verified}`}
                                user={user}
                            />
                        </AppPageCard>
                        <AppPageCard
                            title="Mode penguji"
                            className="flex flex-col gap-4"
                        >
                            <TesterForm
                                key={`${user.tester}|${user.testerUntil}`}
                                user={user}
                            />
                        </AppPageCard>
                    </div>
                    <AppPageCard
                        title="Tindakan akun"
                        description="Password dan peran tidak bisa diubah dari sini."
                        className="flex flex-col gap-4"
                    >
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" onClick={toggleBan}>
                                <Ban aria-hidden="true" />
                                {user.banned
                                    ? 'Buka blokir'
                                    : 'Blokir pengguna'}
                            </Button>
                            <Button variant="destructive" onClick={destroy}>
                                <Trash2 aria-hidden="true" />
                                Hapus akun
                            </Button>
                        </div>
                    </AppPageCard>
                </>
            ) : (
                <p className="rounded-2xl border bg-card px-4 py-3 text-sm text-muted-foreground">
                    Akun admin diatur lewat command{' '}
                    <code className="font-mono">
                        php artisan user:make-admin
                    </code>
                    , bukan dari halaman ini.
                </p>
            )}
            {confirmDialog}
        </AppPage>
    );
};

AdminUserShow.layout = (page: ReactNode) => (
    <AppLayout title="Detail pengguna">{page}</AppLayout>
);

export default AdminUserShow;
