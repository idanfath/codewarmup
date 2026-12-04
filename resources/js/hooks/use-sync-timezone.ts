import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

import { jsonHeaders } from '@/lib/http';
import preferences from '@/routes/app/preferences';
import type { Auth } from '@/types/auth';

/** One attempt per page load is enough; props stay stale until the next visit. */
let sentZone: string | null = null;

/**
 * Saves the browser's time zone on the account when it differs (SRS F-21), so
 * "today" and the streak follow the user's clock. Covers every way in
 * (password, Google, register) and moving to another zone. Silent on failure.
 */
export function useSyncTimezone(): void {
  const { auth } = usePage<{ auth?: Auth }>().props;
  const saved = auth?.user?.timezone ?? null;

  useEffect(() => {
    if (!auth?.user) {
      return;
    }

    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;

    if (!zone || zone === saved || zone === sentZone) {
      return;
    }

    sentZone = zone;
    void fetch(preferences.update().url, {
      method: 'PATCH',
      credentials: 'same-origin',
      headers: { ...jsonHeaders(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ timezone: zone }),
    }).catch(() => undefined);
  }, [auth?.user, saved]);
}
