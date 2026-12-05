import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';

import { AppPage, AppPageCard } from '@/components/layout/app-page';
import { Button } from '@/components/ui/button';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { UserAvatar } from '@/components/ui/user-avatar';
import { AdminPagination } from '@/features/admin/components/admin-pagination';
import { SegmentedLinks } from '@/features/admin/components/segmented-links';
import { UserBadges } from '@/features/admin/components/user-badges';
import { formatNumber, formatUsd } from '@/features/admin/lib/format';
import type {
    AdminUserRow,
    Paginated,
    UserFilter,
} from '@/features/admin/types';
import AppLayout from '@/layout/AppLayout';
import { formatDate } from '@/lib/date';
import admin from '@/routes/admin';

const FILTERS: { value: UserFilter; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'tester', label: 'Penguji' },
    { value: 'banned', label: 'Diblokir' },
    { value: 'unverified', label: 'Belum verifikasi' },
    { value: 'admin', label: 'Admin' },
];

const AdminUsers: InertiaPageWithLayout<{
    users: Paginated<AdminUserRow>;
    filters: { q: string; filter: UserFilter };
}> = ({ users, filters }) => {
    const [search, setSearch] = useState(filters.q);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            admin.users.index.url({
                query: {
                    q: search.trim() || undefined,
                    filter:
                        filters.filter === 'all' ? undefined : filters.filter,
                },
            }),
            {},
            { preserveState: true },
        );
    };

    return (
        <AppPage
            title="Pengguna"
            description="Cari, ubah data, atur mode penguji, blokir atau hapus akun."
        >
            <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <form
                    onSubmit={submit}
                    className="flex w-full gap-2 md:max-w-sm"
                >
                    <InputGroup className="flex-1">
                        <InputGroupAddon align="inline-start">
                            <Search />
                        </InputGroupAddon>
                        <InputGroupInput
                            type="search"
                            placeholder="Cari nama atau email"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            aria-label="Cari pengguna"
                        />
                    </InputGroup>
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>
                <SegmentedLinks
                    label="Saring pengguna"
                    items={FILTERS.map((item) => ({
                        label: item.label,
                        href: admin.users.index({
                            query: {
                                q: filters.q || undefined,
                                filter:
                                    item.value === 'all'
                                        ? undefined
                                        : item.value,
                            },
                        }),
                        active: item.value === filters.filter,
                    }))}
                />
            </div>

            <AppPageCard className="flex flex-col gap-4 p-0 pb-4 md:p-0 md:pb-4">
                {users.data.length === 0 ? (
                    <p className="px-6 py-12 text-center text-sm text-muted-foreground">
                        Tidak ada pengguna yang cocok.
                    </p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-6">Pengguna</TableHead>
                                <TableHead className="text-right">
                                    Soal
                                </TableHead>
                                <TableHead className="text-right">
                                    Attempt
                                </TableHead>
                                <TableHead className="text-right">
                                    Peringatan
                                </TableHead>
                                <TableHead className="text-right">
                                    Biaya 30 hari
                                </TableHead>
                                <TableHead className="pr-6 text-right">
                                    Bergabung
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.map((user) => (
                                <TableRow key={user.id} className="relative">
                                    <TableCell className="pl-6">
                                        <Link
                                            href={admin.users.show(user.id)}
                                            className="flex items-center gap-3 outline-none after:absolute after:inset-0 focus-visible:underline"
                                        >
                                            <UserAvatar
                                                user={{
                                                    name: user.name,
                                                    avatar_url: user.avatarUrl,
                                                }}
                                                size="sm"
                                                className="shrink-0"
                                            />
                                            <span className="flex min-w-0 flex-col gap-0.5">
                                                <span className="flex flex-wrap items-center gap-1.5 font-medium">
                                                    {user.name}
                                                    <UserBadges user={user} />
                                                </span>
                                                <span className="truncate text-xs text-muted-foreground">
                                                    {user.email}
                                                </span>
                                            </span>
                                        </Link>
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatNumber(user.problems)}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatNumber(user.attempts)}
                                    </TableCell>
                                    <TableCell
                                        className={
                                            user.warnings > 0
                                                ? 'text-right font-semibold text-warning tabular-nums'
                                                : 'text-right tabular-nums'
                                        }
                                    >
                                        {formatNumber(user.warnings)}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatUsd(user.cost30d)}
                                    </TableCell>
                                    <TableCell className="pr-6 text-right text-muted-foreground">
                                        {formatDate(
                                            user.joinedAt,
                                            'd MMM yyyy',
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
                <div className="px-6">
                    <AdminPagination page={users} />
                </div>
            </AppPageCard>
        </AppPage>
    );
};

AdminUsers.layout = (page: ReactNode) => (
    <AppLayout title="Pengguna">{page}</AppLayout>
);

export default AdminUsers;
