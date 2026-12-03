import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { useMediaQuery } from '@/hooks/use-media-query';

import { DeleteAccountDialog } from './delete-account-dialog';

export function DangerCard({ hasPassword }: { hasPassword: boolean }) {
  const [open, setOpen] = useState(false);
  const isDesktop = useMediaQuery('(min-width: 768px)');

  return (
    <>
      {isDesktop ? (
        <section className="flex items-center justify-between gap-6 rounded-3xl border border-destructive bg-card p-6">
          <div className="flex flex-col gap-1">
            <h2 className="font-heading text-lg font-bold tracking-tight text-destructive">
              Hapus akun
            </h2>
            <p className="text-sm text-muted-foreground">
              Semua soal, attempt, review, dan file materi kamu ikut terhapus permanen.
            </p>
          </div>
          <Button variant="destructive" onClick={() => setOpen(true)}>
            Hapus akun
          </Button>
        </section>
      ) : (
        <button
          type="button"
          onClick={() => setOpen(true)}
          className="flex flex-col gap-1 rounded-3xl border border-destructive bg-card p-4 text-left outline-none focus-visible:ring-3 focus-visible:ring-destructive/20"
        >
          <span className="font-heading font-bold text-destructive">Hapus akun</span>
          <span className="text-sm text-muted-foreground">
            Semua soal, attempt, dan file ikut terhapus.
          </span>
        </button>
      )}
      <DeleteAccountDialog open={open} onOpenChange={setOpen} hasPassword={hasPassword} />
    </>
  );
}
