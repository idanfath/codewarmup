import { Link, usePage } from '@inertiajs/react';
import { Ellipsis, PanelLeft } from 'lucide-react';

import { Logo } from '@/components/brand/logo';
import {
  appNavigation,
  filterNavCategories,
  isNavItemActive,
} from '@/components/layout/app-navigation';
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

  const toggle = (
    <Button
      variant="ghost"
      size="icon-sm"
      onClick={toggleSidebar}
      aria-label={collapsed ? 'Buka sidebar' : 'Tutup sidebar'}
      aria-expanded={!collapsed}
      className="text-muted-foreground"
    >
      <PanelLeft aria-hidden="true" />
    </Button>
  );

  return (
    <Sidebar className={className} collapsible="icon">
      <SidebarHeader
        className={
          collapsed
            ? 'items-center gap-3 px-2 pt-5'
            : 'flex-row items-center justify-between gap-2 px-4 pt-5 pb-2'
        }
      >
        <Logo type={collapsed ? 'mark' : 'lockup'} />
        {toggle}
      </SidebarHeader>
      <SidebarContent>
        {categories.map((category) => (
          <SidebarGroup key={category.id}>
            <SidebarGroupContent>
              <SidebarMenu>
                {category.items.map((item) => {
                  const Icon = item.icon;
                  const isActive = isNavItemActive(item, currentPath);
                  const unread = item.unreadBadge ? unreadCount : 0;

                  return (
                    <SidebarMenuItem key={item.label}>
                      <SidebarMenuButton
                        asChild
                        isActive={isActive}
                        tooltip={item.label}
                      >
                        <Link
                          href={item.href}
                          aria-current={isActive ? 'page' : undefined}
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
                          <Badge variant="accent" aria-label={`${unread} belum dibaca`}>
                            {unread > 99 ? '99+' : unread}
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
      <SidebarFooter className="border-t p-3 group-data-[collapsible=icon]:items-center group-data-[collapsible=icon]:p-2 group-data-[collapsible=icon]:pb-4">
        <UserMenu user={user} side={collapsed ? 'right' : 'top'}>
          <button
            type="button"
            aria-label="Menu akun"
            className="flex w-full items-center gap-3 rounded-md p-1 text-left outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-sidebar-ring group-data-[collapsible=icon]:size-10 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0"
          >
            <UserAvatar user={user} size="sm" className="size-9 shrink-0" />
            <span className="grid min-w-0 flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
              <span className="truncate text-sm font-semibold">{user.name}</span>
              <span className="truncate text-xs text-muted-foreground">
                {user.email}
              </span>
            </span>
            <Ellipsis
              className="mr-1 size-4 shrink-0 text-muted-foreground group-data-[collapsible=icon]:hidden"
              aria-hidden="true"
            />
          </button>
        </UserMenu>
      </SidebarFooter>
    </Sidebar>
  );
}

export { AppSidebar };
