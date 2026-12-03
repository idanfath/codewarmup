import { Bell } from 'lucide-react';

type NotificationEmptyProps = {
  hasSearch: boolean;
};

export function NotificationEmpty({ hasSearch }: NotificationEmptyProps) {
  return (
    <div className="flex flex-col items-center gap-3 px-6 py-16 text-center">
      <span className="grid size-12 place-items-center rounded-md bg-accent text-ember-text">
        <Bell className="size-6" aria-hidden="true" />
      </span>
      <p className="text-sm text-muted-foreground">
        {hasSearch
          ? 'Tidak ada notifikasi yang cocok dengan pencarian.'
          : 'Belum ada notifikasi.'}
      </p>
    </div>
  );
}
