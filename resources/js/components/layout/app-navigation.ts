import { Bell, LayoutGrid, List, Settings, SquareTerminal } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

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
};

const problems: AppNavigationItem = {
  label: 'Soal Saya',
  icon: List,
  href: app.problems.index(),
};

const editor: AppNavigationItem = {
  label: 'Editor',
  icon: SquareTerminal,
  href: app.editor(),
};

const notifications: AppNavigationItem = {
  label: 'Notifikasi',
  icon: Bell,
  href: app.notifications(),
  unreadBadge: true,
};

const settings: AppNavigationItem = {
  label: 'Pengaturan',
  icon: Settings,
  href: app.settings(),
};

export const appNavigation: AppNavigationCategory[] = [
  {
    id: 'application',
    hidden: true,
    label: 'Aplikasi',
    items: [dashboard, problems, editor, notifications],
  },
];

export const mobileAppNavigation: AppNavigationCategory = {
  id: 'mobile',
  label: 'Navigasi',
  items: [dashboard, problems, editor, settings],
};

export function isNavItemActive(item: AppNavigationItem, path: string): boolean {
  const target = item.href.url;

  return path === target || (target !== app.dashboard().url && path.startsWith(`${target}/`));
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
