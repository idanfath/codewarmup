import { format, formatDistanceToNow } from 'date-fns';
import { id } from 'date-fns/locale';

export function formatRelativeTime(dateString: string): string {
  try {
    const date = new Date(dateString);
    const relative = formatDistanceToNow(date, {
      addSuffix: true,
      locale: id,
    });

    return relative.charAt(0).toUpperCase() + relative.slice(1);
  } catch {
    return dateString;
  }
}

export function formatDate(
  dateString: string,
  formatStr: string = 'dd MMMM yyyy, HH:mm',
): string {
  try {
    const date = new Date(dateString);

    return format(date, formatStr, { locale: id });
  } catch {
    return dateString;
  }
}

export function formatDateDivider(dateString: string): string {
  try {
    const date = new Date(dateString);
    const now = new Date();

    const isToday =
      date.getDate() === now.getDate() &&
      date.getMonth() === now.getMonth() &&
      date.getFullYear() === now.getFullYear();

    const yesterday = new Date(now);
    yesterday.setDate(now.getDate() - 1);

    const isYesterday =
      date.getDate() === yesterday.getDate() &&
      date.getMonth() === yesterday.getMonth() &&
      date.getFullYear() === yesterday.getFullYear();

    if (isToday) {
return 'Hari ini';
}

    if (isYesterday) {
return 'Kemarin';
}

    return format(date, 'EEEE, d MMMM yyyy', { locale: id });
  } catch {
    return dateString;
  }
}

/** "14 menit lalu": short relative time without the "sekitar"/"yang" filler. */
export function formatAgo(dateString: string): string {
  try {
    return formatDistanceToNow(new Date(dateString), {
      addSuffix: true,
      locale: id,
    })
      .replace(/^sekitar /, '')
      .replace('yang lalu', 'lalu');
  } catch {
    return dateString;
  }
}

/** "Hari ini", "Kemarin", or a short day like "2 Des" (in the viewer's zone). */
export function formatShortDay(dateString: string): string {
  try {
    const label = formatDateDivider(dateString);

    return label === 'Hari ini' || label === 'Kemarin'
      ? label
      : format(new Date(dateString), 'd MMM', { locale: id });
  } catch {
    return dateString;
  }
}
