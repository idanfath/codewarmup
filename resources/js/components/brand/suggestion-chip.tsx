import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

type SuggestionChipProps = Omit<ComponentProps<'button'>, 'type'> & {
  onClick?: () => void;
};

function SuggestionChip({ className, children, ...props }: SuggestionChipProps) {
  return (
    <button
      type="button"
      className={cn(
        'inline-flex h-8 items-center rounded-full border border-primary bg-card px-3.5 text-xs font-medium text-ember-text transition-colors outline-none hover:bg-accent focus-visible:ring-3 focus-visible:ring-primary/20',
        className,
      )}
      {...props}
    >
      {children}
    </button>
  );
}

export { SuggestionChip };
