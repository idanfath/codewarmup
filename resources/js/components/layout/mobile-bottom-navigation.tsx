import { Link, usePage } from '@inertiajs/react';

import {
    filterNavItems,
    isNavItemActive,
    mobileAppNavigation,
} from '@/components/layout/app-navigation';
import { cn } from '@/lib/utils';
import type { Auth } from '@/types/auth';

function MobileBottomNavigation() {
    const {
        url,
        props: { auth },
    } = usePage<{ auth: Auth }>();
    const currentPath = url.split('?')[0];
    const items = filterNavItems(mobileAppNavigation.items, auth.user?.role);

    return (
        <nav
            aria-label="Navigasi aplikasi"
            className="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-card pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            <div className="mx-auto flex max-w-md gap-1 p-1.5">
                {items.map((item) => {
                    const Icon = item.icon;
                    const isActive = isNavItemActive(item, currentPath);

                    return (
                        <Link
                            key={item.label}
                            href={item.href}
                            aria-current={isActive ? 'page' : undefined}
                            className={cn(
                                'flex min-w-0 flex-1 flex-col items-center justify-center gap-1 rounded-md py-2 text-xs font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                isActive
                                    ? 'bg-accent text-ember-text'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            <Icon className="size-5" aria-hidden="true" />
                            {item.label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}

export { MobileBottomNavigation };
