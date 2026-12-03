import { useId } from 'react';

import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { cn } from '@/lib/utils';
import type { Theme } from '@/types/enum';

type ThemePickerProps = {
  value: Theme;
  onChange: (theme: Theme) => void;
};

const options: { value: Theme; label: string }[] = [
  { value: 'light', label: 'Terang' },
  { value: 'dark', label: 'Gelap' },
  { value: 'system', label: 'Ikuti sistem' },
];

/** Fixed light/dark miniatures; they do not follow the active theme. */
function Miniature({ tone }: { tone: 'light' | 'dark' }) {
  const light = tone === 'light';

  return (
    <div
      className={cn(
        'flex h-full flex-1 gap-1.5 p-2',
        light ? 'bg-cream' : 'bg-ink',
      )}
    >
      <div
        className={cn(
          'w-2.5 shrink-0 rounded-sm',
          light ? 'bg-ink/5' : 'bg-cream/10',
        )}
      />
      <div className="flex flex-1 flex-col gap-1.5">
        <div
          className={cn(
            'h-5 rounded-sm',
            light ? 'bg-cream ring-1 ring-ink/10' : 'bg-cream/10',
          )}
        />
        <div className="h-1.5 w-8 rounded-full bg-ember" />
      </div>
    </div>
  );
}

function Preview({ value }: { value: Theme }) {
  return (
    <div
      aria-hidden="true"
      className="flex h-20 overflow-hidden rounded-sm border border-border"
    >
      {value === 'light' && <Miniature tone="light" />}
      {value === 'dark' && <Miniature tone="dark" />}
      {value === 'system' && (
        <>
          <Miniature tone="light" />
          <Miniature tone="dark" />
        </>
      )}
    </div>
  );
}

export function ThemePicker({ value, onChange }: ThemePickerProps) {
  const baseId = useId();

  return (
    <RadioGroup
      value={value}
      onValueChange={(next) => onChange(next as Theme)}
      aria-label="Tema"
      className="grid-cols-3 gap-3"
    >
      {options.map((option) => {
        const id = `${baseId}-${option.value}`;

        return (
          <label
            key={option.value}
            htmlFor={id}
            className={cn(
              'flex cursor-pointer flex-col gap-3 rounded-lg border bg-card p-2 transition-colors has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-primary/20',
              value === option.value && 'border-primary bg-surface-warm',
            )}
          >
            <Preview value={option.value} />
            <span className="flex items-center gap-2 px-1 pb-1 text-sm font-semibold">
              <RadioGroupItem id={id} value={option.value} />
              {option.label}
            </span>
          </label>
        );
      })}
    </RadioGroup>
  );
}

const segmentLabels: Record<Theme, string> = {
  light: 'Terang',
  dark: 'Gelap',
  system: 'Sistem',
};

/** Mobile 3-way segmented control on the same radio primitive. */
export function ThemeSegmented({ value, onChange }: ThemePickerProps) {
  const baseId = useId();

  return (
    <RadioGroup
      value={value}
      onValueChange={(next) => onChange(next as Theme)}
      aria-label="Tema"
      className="grid-cols-3 gap-1 rounded-lg bg-surface-warm p-1"
    >
      {options.map((option) => {
        const id = `${baseId}-${option.value}`;

        return (
          <label
            key={option.value}
            htmlFor={id}
            className={cn(
              'grid h-10 cursor-pointer place-items-center rounded-md text-sm transition-colors has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-primary/20',
              value === option.value
                ? 'border bg-card font-semibold shadow-xs'
                : 'text-muted-foreground',
            )}
          >
            <RadioGroupItem id={id} value={option.value} className="sr-only" />
            {segmentLabels[option.value]}
          </label>
        );
      })}
    </RadioGroup>
  );
}
