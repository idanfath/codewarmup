import { Link, usePage } from '@inertiajs/react';
import { Ellipsis, PanelLeft } from 'lucide-react';

import { Logo } from '@/components/brand/logo';
import {
    appNavigation,
    filterNavCategories,
    isNavItemActive,
} from '@/components/layout/app-navigation';
import { TesterBadge } from '@/components/layout/tester-badge';
import { UserMenu } from '@/components/layout/user-menu';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { UserAvatar } from '@/components/ui/user-avatar';
import type { Auth } from '@/types/auth';

type AppSidebarProps = {
    className?: string;
};

function AppSidebar({ className }: AppSidebarProps) {
    const {
        url,
        props: { auth },
    } = usePage<{ auth: Auth }>();
    const { state, toggleSidebar } = useSidebar();
    const collapsed = state === 'collapsed';
    const currentPath = url.split('?')[0];
    const user = auth.user;
    const unreadCount = auth.unread_notifications_count ?? 0;
    const categories = filterNavCategories(appNavigation, user?.role);

    // Expanded and collapsed share one layout; only the width animates.
    // Icons sit at the same x in both states (centred in the 72px rail), the
    // lockup is clipped down to its mark, and labels fade while being clipped.

    return (
        <Sidebar className={className} collapsible="icon">
            <SidebarHeader className="relative flex-row items-center gap-2 px-5 pt-5 pb-2">
                {/* lockup is 505x120; at 32px tall the mark is the first 32px */}
                <div className="w-[135px] shrink-0 overflow-hidden transition-[width] duration-200 ease-[cubic-bezier(0.2,0,0,1)] group-data-[collapsible=icon]:w-8">
                    <Logo
                        type="lockup"
                        tabIndex={collapsed ? -1 : undefined}
                        imageClassName="max-w-none"
                    />
                </div>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    onClick={toggleSidebar}
                    aria-label="Tutup sidebar"
                    aria-expanded={!collapsed}
                    aria-hidden={collapsed || undefined}
                    tabIndex={collapsed ? -1 : undefined}
                    className="ml-auto text-muted-foreground transition-opacity duration-150 group-data-[collapsible=icon]:pointer-events-none group-data-[collapsible=icon]:opacity-0"
                >
                    <PanelLeft aria-hidden="true" />
                </Button>
                {collapsed && (
                    <button
                        type="button"
                        onClick={toggleSidebar}
                        aria-label="Buka sidebar"
                        aria-expanded={false}
                        title="Buka sidebar"
                        className="absolute top-[18px] left-4 grid size-10 place-items-center rounded-md bg-sidebar text-muted-foreground opacity-0 transition-opacity outline-none hover:bg-muted hover:opacity-100 focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                    >
                        <PanelLeft className="size-5" aria-hidden="true" />
                    </button>
                )}
            </SidebarHeader>
            <SidebarContent>
                {categories.map((category) => (
                    <SidebarGroup key={category.id} className="px-3">
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {category.items.map((item) => {
                                    const Icon = item.icon;
                                    const isActive = isNavItemActive(
                                        item,
                                        currentPath,
                                    );
                                    const unread = item.unreadBadge
                                        ? unreadCount
                                        : 0;

                                    return (
                                        <SidebarMenuItem key={item.label}>
                                            <SidebarMenuButton
                                                asChild
                                                isActive={isActive}
                                                tooltip={item.label}
                                            >
                                                <Link
                                                    href={item.href}
                                                    aria-current={
                                                        isActive
                                                            ? 'page'
                                                            : undefined
                                                    }
                                                >
                                                    <span className="relative flex">
                                                        <Icon />
                                                        {unread > 0 && (
                                                            <span
                                                                aria-hidden="true"
                                                                className="absolute -top-0.5 -right-0.5 hidden size-2 rounded-full bg-ember ring-2 ring-sidebar group-data-[collapsible=icon]:block"
                                                            />
                                                        )}
                                                    </span>
                                                    <span>{item.label}</span>
                                                </Link>
                                            </SidebarMenuButton>
                                            {unread > 0 && (
                                                <SidebarMenuBadge className="right-3 peer-data-[size=default]/menu-button:top-2.5">
                                                    <Badge
                                                        variant="accent"
                                                        aria-label={`${unread} belum dibaca`}
                                                    >
                                                        {unread > 99
                                                            ? '99+'
                                                            : unread}
                                                    </Badge>
                                                </SidebarMenuBadge>
                                            )}
                                        </SidebarMenuItem>
                                    );
                                })}
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                ))}
            </SidebarContent>
            <SidebarFooter className="border-t p-3">
                {user.tester_active && (
                    <div className="px-1.5 transition-opacity duration-200 group-data-[collapsible=icon]:pointer-events-none group-data-[collapsible=icon]:opacity-0">
                        <TesterBadge user={user} />
                    </div>
                )}
                <UserMenu user={user} side={collapsed ? 'right' : 'top'}>
                    <button
                        type="button"
                        aria-label="Menu akun"
                        className="flex w-full items-center gap-3 overflow-hidden rounded-md p-1.5 text-left whitespace-nowrap outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                    >
                        <UserAvatar
                            user={user}
                            size="sm"
                            className="size-9 shrink-0"
                        />
                        <span className="grid min-w-0 flex-1 text-left leading-tight transition-opacity duration-200 group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:duration-75">
                            <span className="truncate text-sm font-semibold">
                                {user.name}
                            </span>
                            <span className="truncate text-xs text-muted-foreground">
                                {user.email}
                            </span>
                        </span>
                        <Ellipsis
                            className="mr-1 size-4 shrink-0 text-muted-foreground transition-opacity duration-200 group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:duration-75"
                            aria-hidden="true"
                        />
                    </button>
                </UserMenu>
            </SidebarFooter>
        </Sidebar>
    );
}

export { AppSidebar };
