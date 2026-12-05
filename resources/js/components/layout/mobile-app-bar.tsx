import { Link, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';

import { Logo } from '@/components/brand/logo';
import { TesterBadge } from '@/components/layout/tester-badge';
import { UserMenu } from '@/components/layout/user-menu';
import { UserAvatar } from '@/components/ui/user-avatar';
import app from '@/routes/app';
import type { Auth } from '@/types/auth';

/** Top app bar below `md`: lockup on the left, account menu on the right. */
function MobileAppBar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const unread = auth.unread_notifications_count ?? 0;

    return (
        <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between border-b border-border bg-card px-4 md:hidden">
            <Logo />
            <div className="flex items-center gap-2">
                <TesterBadge user={auth.user} />
                <Link
                    href={app.notifications()}
                    aria-label={
                        unread > 0
                            ? `Notifikasi, ${unread} belum dibaca`
                            : 'Notifikasi'
                    }
                    className="relative grid size-9 place-items-center rounded-md text-foreground outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <Bell className="size-5" aria-hidden="true" />
                    {unread > 0 && (
                        <span
                            aria-hidden="true"
                            className="absolute top-1.5 right-1.5 size-2 rounded-full bg-ember ring-2 ring-card"
                        />
                    )}
                </Link>
                <UserMenu user={auth.user} side="bottom" align="end">
                    <button
                        type="button"
                        aria-label="Menu akun"
                        className="rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <UserAvatar user={auth.user} size="sm" />
                    </button>
                </UserMenu>
            </div>
        </header>
    );
}

export { MobileAppBar };
