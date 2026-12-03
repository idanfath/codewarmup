import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';

import appearanceRoutes from '@/routes/app/appearance';
import type { Theme } from '@/types/enum';

const DARK_QUERY = '(prefers-color-scheme: dark)';

export function applyAppearance(theme: Theme): void {
  const dark =
    theme === 'dark' ||
    (theme === 'system' && window.matchMedia(DARK_QUERY).matches);

  document.documentElement.classList.toggle('dark', dark);
}

/**
 * Keeps the `dark` class in sync with the saved theme and follows the OS
 * preference while the theme is `system`. `update` applies the choice at once
 * and then saves it on the account.
 */
export function useAppearance() {
  const { appearance } = usePage<{ appearance?: Theme }>().props;
  const saved = appearance ?? 'system';
  const [pending, setPending] = useState<{ base: Theme; value: Theme } | null>(
    null,
  );
  // Show the optimistic choice until the server value catches up.
  const theme = pending && pending.base === saved ? pending.value : saved;

  useEffect(() => {
    applyAppearance(theme);

    if (theme !== 'system') {
      return;
    }

    const query = window.matchMedia(DARK_QUERY);
    const onChange = () => applyAppearance('system');
    query.addEventListener('change', onChange);

    return () => query.removeEventListener('change', onChange);
  }, [theme]);

  const update = useCallback(
    (next: Theme) => {
      setPending({ base: saved, value: next });
      applyAppearance(next);
      router.patch(
        appearanceRoutes.update().url,
        { theme: next },
        { preserveScroll: true, preserveState: true },
      );
    },
    [saved],
  );

  return { theme, update };
}
