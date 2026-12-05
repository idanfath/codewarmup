import {
    Bell,
    ChartColumn,
    LayoutGrid,
    List,
    Megaphone,
    Server,
    Settings,
    ShieldAlert,
    SquareTerminal,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

import admin from '@/routes/admin';
import app from '@/routes/app';
import type { UserRole } from '@/types';
import type { RouteDefinition } from '@/wayfinder';

export type AppNavigationItem = {
    label: string;
    icon: LucideIcon;
    href: RouteDefinition<'get'>;
    allowedRoles?: UserRole[];
    /** Shows the unread notifications count on this item. */
    unreadBadge?: boolean;
    /** Active only on its own URL, not on the pages below it. */
    exact?: boolean;
};

export type AppNavigationCategory = {
    id: 'application' | 'mobile' | string;
    hidden?: boolean;
    label: string;
    items: AppNavigationItem[];
};

const dashboard: AppNavigationItem = {
    label: 'Dashboard',
    icon: LayoutGrid,
    href: app.dashboard(),
    allowedRoles: ['user'],
};

const problems: AppNavigationItem = {
    label: 'Soal Saya',
    icon: List,
    href: app.problems.index(),
    allowedRoles: ['user'],
};

const editor: AppNavigationItem = {
    label: 'Editor',
    icon: SquareTerminal,
    href: app.editor(),
    allowedRoles: ['user'],
};

const notifications: AppNavigationItem = {
    label: 'Notifikasi',
    icon: Bell,
    href: app.notifications(),
    unreadBadge: true,
    allowedRoles: ['user'],
};

const settings: AppNavigationItem = {
    label: 'Pengaturan',
    icon: Settings,
    href: app.settings(),
};

const adminOverview: AppNavigationItem = {
    label: 'Ringkasan',
    icon: LayoutGrid,
    href: admin.dashboard(),
    allowedRoles: ['admin'],
    exact: true,
};

const adminUsage: AppNavigationItem = {
    label: 'Pemakaian AI',
    icon: ChartColumn,
    href: admin.usage(),
    allowedRoles: ['admin'],
};

const adminUsers: AppNavigationItem = {
    label: 'Pengguna',
    icon: Users,
    href: admin.users.index(),
    allowedRoles: ['admin'],
};

const adminModeration: AppNavigationItem = {
    label: 'Moderasi',
    icon: ShieldAlert,
    href: admin.moderation.index(),
    allowedRoles: ['admin'],
};

const adminNotifications: AppNavigationItem = {
    label: 'Kirim notifikasi',
    icon: Megaphone,
    href: admin.notifications.index(),
    allowedRoles: ['admin'],
};

const adminSystem: AppNavigationItem = {
    label: 'Sistem',
    icon: Server,
    href: admin.system(),
    allowedRoles: ['admin'],
};

export const appNavigation: AppNavigationCategory[] = [
    {
        id: 'application',
        hidden: true,
        label: 'Aplikasi',
        items: [dashboard, problems, editor, notifications],
    },
    {
        id: 'admin',
        hidden: true,
        label: 'Admin',
        items: [
            adminOverview,
            adminUsage,
            adminUsers,
            adminModeration,
            adminNotifications,
            adminSystem,
        ],
    },
];

export const mobileAppNavigation: AppNavigationCategory = {
    id: 'mobile',
    label: 'Navigasi',
    items: [
        dashboard,
        problems,
        editor,
        adminOverview,
        adminUsers,
        adminModeration,
        adminSystem,
        settings,
    ],
};

export function isNavItemActive(
    item: AppNavigationItem,
    path: string,
): boolean {
    const target = item.href.url;

    return (
        path === target ||
        (!item.exact &&
            target !== app.dashboard().url &&
            path.startsWith(`${target}/`))
    );
}

export function isNavItemAllowed(
    item: AppNavigationItem,
    role?: UserRole | null,
): boolean {
    if (!item.allowedRoles?.length) {
        return true;
    }

    if (!role) {
        return false;
    }

    return item.allowedRoles.includes(role);
}

export function filterNavItems(
    items: AppNavigationItem[],
    role?: UserRole | null,
): AppNavigationItem[] {
    return items.filter((item) => isNavItemAllowed(item, role));
}

export function filterNavCategories(
    categories: AppNavigationCategory[],
    role?: UserRole | null,
): AppNavigationCategory[] {
    return categories
        .map((category) => ({
            ...category,
            items: filterNavItems(category.items, role),
        }))
        .filter((category) => category.items.length > 0);
}
