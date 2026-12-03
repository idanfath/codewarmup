import { usePage } from '@inertiajs/react';

import { Logo } from '@/components/brand/logo';
import { UserMenu } from '@/components/layout/user-menu';
import { UserAvatar } from '@/components/ui/user-avatar';
import type { Auth } from '@/types/auth';

/** Top app bar below `md`: lockup on the left, account menu on the right. */
function MobileAppBar() {
  const { auth } = usePage<{ auth: Auth }>().props;

  return (
    <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between border-b border-border bg-card px-4 md:hidden">
      <Logo />
      <UserMenu user={auth.user} side="bottom" align="end">
        <button
          type="button"
          aria-label="Menu akun"
          className="rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring"
        >
          <UserAvatar user={auth.user} size="sm" />
        </button>
      </UserMenu>
    </header>
  );
}

export { MobileAppBar };
