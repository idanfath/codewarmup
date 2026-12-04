import { Mic, X } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type PromptBoxProps = {
  value?: string;
  onChange?: (value: string) => void;
  onMicClick?: () => void;
  /** Hides the mic, e.g. when voice input is not configured. */
  showMic?: boolean;
  micState?: 'idle' | 'recording' | 'transcribing';
  /** Seconds recorded so far, shown while recording. */
  recordingSeconds?: number;
  onMicStop?: () => void;
  onMicCancel?: () => void;
  placeholder?: string;
  maxLength?: number;
  className?: string;
};

function PromptBox({
  value,
  onChange,
  onMicClick,
  showMic = true,
  micState = 'idle',
  recordingSeconds = 0,
  onMicStop,
  onMicCancel,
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
        {showMic && micState === 'idle' && (
          <Button type="button" variant="outline" size="sm" onClick={onMicClick}>
            <Mic aria-hidden="true" />
            Bicara
          </Button>
        )}
        {showMic && micState === 'recording' && (
          <div className="flex items-center gap-1">
            <Button
              type="button"
              variant="ghost"
              size="sm"
              aria-label="Batalkan rekaman"
              onClick={onMicCancel}
            >
              <X aria-hidden="true" />
            </Button>
            <Button type="button" size="sm" onClick={onMicStop}>
              <span
                aria-hidden="true"
                className="size-2 animate-pulse rounded-full bg-current"
              />
              <span className="font-mono tabular-nums">
                {formatSeconds(recordingSeconds)}
              </span>
              Selesai
            </Button>
          </div>
        )}
        {showMic && micState === 'transcribing' && (
          <Button type="button" variant="outline" size="sm" disabled>
            <Spinner />
            Menyalin suara…
          </Button>
        )}
      </div>
    </div>
  );
}

function formatSeconds(total: number): string {
  return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
}

export { PromptBox };
