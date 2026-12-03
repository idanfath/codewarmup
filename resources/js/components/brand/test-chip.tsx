import { cn } from '@/lib/utils';

type TestChipProps = {
  index: number;
  status: 'passed' | 'failed' | 'pending';
  className?: string;
};

const statusClass = {
  passed: 'bg-success-soft text-success',
  failed: 'bg-destructive-soft text-destructive',
  pending: 'bg-muted text-muted-foreground',
};

const statusLabel = {
  passed: 'lolos',
  failed: 'belum lolos',
  pending: 'belum dijalankan',
};

function TestChip({ index, status, className }: TestChipProps) {
  return (
    <span
      className={cn(
        'inline-flex h-6 items-center rounded-sm px-2 font-mono text-xs font-semibold',
        statusClass[status],
        className,
      )}
      aria-label={`Tes ${index} ${statusLabel[status]}`}
    >
      #{index}
    </span>
  );
}

export { TestChip };
