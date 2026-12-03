import { languages } from '@/components/brand/languages';
import type { LanguageId } from '@/components/brand/languages';
import { cn } from '@/lib/utils';

type LanguageIconProps = {
  language: LanguageId;
  size?: 'sm' | 'md' | 'lg';
  className?: string;
};

const sizeClass = {
  sm: 'size-5 text-[9px]',
  md: 'size-7 text-[11px]',
  lg: 'size-10 text-sm',
};

/** Monogram placeholder; official icons can replace it later. */
function LanguageIcon({ language, size = 'md', className }: LanguageIconProps) {
  const info = languages[language];

  return (
    <span
      role="img"
      aria-label={info.label}
      className={cn(
        'inline-flex shrink-0 items-center justify-center rounded-sm font-sans font-bold select-none',
        info.color,
        sizeClass[size],
        className,
      )}
    >
      {info.monogram}
    </span>
  );
}

export { LanguageIcon };
