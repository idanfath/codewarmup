import { useId } from 'react';

import { RadioGroupItem } from '@/components/ui/radio-group';
import { cn } from '@/lib/utils';

type OptionRowProps = {
  title: string;
  description?: string;
  value: string;
  className?: string;
};

/** Radio item for a `RadioGroup`; the whole row is the label. */
function OptionRow({ title, description, value, className }: OptionRowProps) {
  const id = useId();

  return (
    <label
      htmlFor={id}
      className={cn(
        'flex cursor-pointer items-start gap-3 rounded-lg border bg-card p-4 transition-colors has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-primary/20 has-data-[state=checked]:border-primary has-data-[state=checked]:bg-surface-warm',
        className,
      )}
    >
      <RadioGroupItem id={id} value={value} className="mt-0.5" />
      <span className="flex min-w-0 flex-col gap-0.5">
        <span className="text-sm font-semibold">{title}</span>
        {description && (
          <span className="text-sm text-muted-foreground">{description}</span>
        )}
      </span>
    </label>
  );
}

export { OptionRow };
