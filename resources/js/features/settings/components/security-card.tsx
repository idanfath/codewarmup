import { ChevronRight } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardTitle } from '@/components/ui/card';
import { useMediaQuery } from '@/hooks/use-media-query';
import { formatAgo } from '@/lib/date';

import type { SettingsSecurity } from '../types';
import { PasswordDialog } from './password-dialog';

function passwordNote(security: SettingsSecurity): string {
  if (!security.has_password) {
    return 'Belum diatur. Kamu masuk dengan Google.';
  }

  return security.password_changed_at
    ? `Terakhir diubah ${formatAgo(security.password_changed_at)}`
    : 'Password sudah diatur.';
}

type SecurityCardProps = {
  security: SettingsSecurity;
  onLogout: () => void;
};

/** Desktop: Keamanan card. Mobile: row list with Ubah password and Keluar. */
export function SecurityCard({ security, onLogout }: SecurityCardProps) {
  const [open, setOpen] = useState(false);
  const isDesktop = useMediaQuery('(min-width: 768px)');
  const action = security.has_password ? 'Ubah password' : 'Atur password';

  return (
    <>
      {isDesktop ? (
        <Card className="gap-4">
          <CardTitle>Keamanan</CardTitle>
          <div className="flex items-center justify-between gap-4">
            <div className="flex flex-col gap-0.5">
              <span className="text-sm font-semibold">Password</span>
              <span className="text-sm text-muted-foreground">
                {passwordNote(security)}
              </span>
            </div>
            <Button variant="outline" onClick={() => setOpen(true)}>
              {action}
            </Button>
          </div>
        </Card>
      ) : (
        <Card className="gap-0 p-0">
          <button
            type="button"
            onClick={() => setOpen(true)}
            className="flex items-center justify-between gap-3 rounded-t-3xl p-4 text-left outline-none focus-visible:ring-3 focus-visible:ring-primary/20"
          >
            <span className="flex flex-col gap-0.5">
              <span className="font-semibold">{action}</span>
              <span className="text-xs text-muted-foreground">
                {passwordNote(security)}
              </span>
            </span>
            <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
          </button>
          <button
            type="button"
            onClick={onLogout}
            className="flex items-center justify-between gap-3 rounded-b-3xl p-4 text-left font-semibold outline-none focus-visible:ring-3 focus-visible:ring-primary/20"
          >
            Keluar
            <ChevronRight className="size-5 text-muted-foreground" aria-hidden="true" />
          </button>
        </Card>
      )}
      <PasswordDialog
        open={open}
        onOpenChange={setOpen}
        hasPassword={security.has_password}
      />
    </>
  );
}
