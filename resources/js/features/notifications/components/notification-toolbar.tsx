import { Maximize2, Minimize2, Search } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { NotificationCategory } from '@/types/enum';

type NotificationToolbarProps = {
  search: string;
  onSearchChange: (value: string) => void;
  category: string | undefined;
  onCategoryChange: (category: NotificationCategory | '') => void;
  isCompact: boolean;
  unreadCount: number;
  onToggleCompact: () => void;
  onMarkAllRead: () => void;
};

export function NotificationToolbar({
  search,
  onSearchChange,
  category,
  onCategoryChange,
  isCompact,
  unreadCount,
  onToggleCompact,
  onMarkAllRead,
}: NotificationToolbarProps) {
  return (
    <div className="flex flex-wrap items-center gap-3">
      <div className="relative min-w-0 max-md:basis-full md:flex-1 md:basis-60">
        <Search
          className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
          aria-hidden="true"
        />
        <Input
          type="search"
          value={search}
          onChange={(event) => onSearchChange(event.target.value)}
          placeholder="Cari notifikasi"
          aria-label="Cari notifikasi"
          className="pl-10"
        />
      </div>
      <Select
        value={category ?? 'all'}
        onValueChange={(value) =>
          onCategoryChange(value === 'all' ? '' : (value as NotificationCategory))
        }
      >
        <SelectTrigger className="w-44 max-md:min-w-0 max-md:flex-1" aria-label="Jenis notifikasi">
          <SelectValue placeholder="Semua notifikasi" />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="all">Semua notifikasi</SelectItem>
          <SelectItem value={NotificationCategory.System}>Sistem</SelectItem>
        </SelectContent>
      </Select>
      <Button
        type="button"
        variant="outline"
        size="icon"
        onClick={onToggleCompact}
        aria-label={isCompact ? 'Tampilan renggang' : 'Tampilan padat'}
        title={isCompact ? 'Tampilan renggang' : 'Tampilan padat'}
        className="max-md:hidden"
      >
        {isCompact ? <Maximize2 /> : <Minimize2 />}
      </Button>
      <Button
        type="button"
        variant="outline"
        onClick={onMarkAllRead}
        disabled={unreadCount === 0}
      >
        Tandai semua dibaca
      </Button>
    </div>
  );
}
