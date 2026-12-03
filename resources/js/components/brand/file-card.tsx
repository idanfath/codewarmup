import { FileText, Image as ImageIcon, X } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

type FileCardProps = {
  name: string;
  size: string;
  kind: 'pdf' | 'image';
  meta?: ReactNode;
  onRemove?: () => void;
  className?: string;
};

function FileCard({ name, size, kind, meta, onRemove, className }: FileCardProps) {
  const Icon = kind === 'pdf' ? FileText : ImageIcon;

  return (
    <div
      className={cn(
        'flex w-full max-w-xs items-center gap-3 rounded-md border bg-card p-2.5 pr-2',
        className,
      )}
    >
      <span
        className={cn(
          'grid size-9 shrink-0 place-items-center rounded-sm',
          kind === 'pdf'
            ? 'bg-destructive-soft text-destructive'
            : 'bg-surface-warm text-ember-text',
        )}
      >
        <Icon className="size-4" aria-hidden="true" />
      </span>
      <div className="min-w-0 flex-1">
        <p className="truncate text-sm font-semibold">{name}</p>
        <p className="truncate font-mono text-xs text-muted-foreground">
          {size}
          {meta ? <span className="ml-2">{meta}</span> : null}
        </p>
      </div>
      {onRemove && (
        <button
          type="button"
          onClick={onRemove}
          aria-label={`Hapus ${name}`}
          className="grid size-7 shrink-0 place-items-center rounded-sm text-muted-foreground transition-colors outline-none hover:bg-muted hover:text-foreground focus-visible:ring-3 focus-visible:ring-primary/20"
        >
          <X className="size-4" aria-hidden="true" />
        </button>
      )}
    </div>
  );
}

export { FileCard };
