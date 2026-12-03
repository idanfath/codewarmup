import { format, parseISO } from 'date-fns';
import { id } from 'date-fns/locale';

/** "RABU, 3 DESEMBER" from an ISO date. */
export function formatHeroDate(isoDate: string): string {
  return format(parseISO(isoDate), 'EEEE, d MMMM', { locale: id }).toUpperCase();
}

export function formatFileSize(bytes: number): string {
  if (bytes < 1024) {
    return `${bytes} B`;
  }

  if (bytes < 1024 * 1024) {
    return `${Math.round(bytes / 1024)} KB`;
  }

  return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}

export function heroSubtitle(current: number, todayDone: boolean): string {
  if (current <= 0) {
    return 'Mulai putaran pertamamu hari ini.';
  }

  return todayDone
    ? `${current} hari beruntun. Hari ini sudah hangat.`
    : `${current} hari beruntun. Satu putaran lagi hari ini biar apinya tetap nyala.`;
}
