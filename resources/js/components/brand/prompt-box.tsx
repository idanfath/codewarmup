import { Mic } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type PromptBoxProps = {
  value?: string;
  onChange?: (value: string) => void;
  onMicClick?: () => void;
  placeholder?: string;
  maxLength?: number;
  className?: string;
};

function PromptBox({
  value,
  onChange,
  onMicClick,
  placeholder = 'Mau latihan apa?',
  maxLength = 500,
  className,
}: PromptBoxProps) {
  const [inner, setInner] = useState('');
  const text = value ?? inner;

  return (
    <div
      className={cn(
        'flex flex-col gap-2 rounded-lg border bg-card p-4 transition-colors focus-within:border-primary focus-within:ring-3 focus-within:ring-primary/20',
        className,
      )}
    >
      <textarea
        value={text}
        maxLength={maxLength}
        placeholder={placeholder}
        aria-label={placeholder}
        rows={3}
        onChange={(event) => {
          setInner(event.target.value);
          onChange?.(event.target.value);
        }}
        className="w-full resize-none border-0 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
      />
      <div className="flex items-center justify-between">
        <span className="font-mono text-xs text-muted-foreground">
          {text.length}/{maxLength}
        </span>
        <Button type="button" variant="outline" size="sm" onClick={onMicClick}>
          <Mic aria-hidden="true" />
          Bicara
        </Button>
      </div>
    </div>
  );
}

export { PromptBox };
