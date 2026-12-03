import { Upload } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { DragEvent } from 'react';

import { cn } from '@/lib/utils';

type UploadZoneProps = {
  onFiles: (files: File[]) => void;
  accept?: string;
  hint?: string;
  title?: string;
  className?: string;
};

function UploadZone({
  onFiles,
  accept,
  hint,
  title = 'Tarik modul atau foto soal ke sini',
  className,
}: UploadZoneProps) {
  const inputRef = useRef<HTMLInputElement>(null);
  const inputId = useId();
  const [dragging, setDragging] = useState(false);

  const emit = (list: FileList | null) => {
    if (list && list.length > 0) {
      onFiles(Array.from(list));
    }
  };

  const handleDrop = (event: DragEvent<HTMLButtonElement>) => {
    event.preventDefault();
    setDragging(false);
    emit(event.dataTransfer.files);
  };

  return (
    <>
      <button
        type="button"
        onClick={() => inputRef.current?.click()}
        onDragOver={(event) => {
          event.preventDefault();
          setDragging(true);
        }}
        onDragLeave={() => setDragging(false)}
        onDrop={handleDrop}
        className={cn(
          'flex w-full items-center gap-4 rounded-lg border border-dashed border-primary/40 bg-surface-warm p-4 text-left transition-colors outline-none focus-visible:ring-3 focus-visible:ring-primary/20',
          dragging && 'border-primary bg-accent',
          className,
        )}
      >
        <span className="grid size-10 shrink-0 place-items-center rounded-md bg-accent text-ember-text">
          <Upload className="size-5" aria-hidden="true" />
        </span>
        <span className="flex min-w-0 flex-col gap-0.5">
          <span className="text-sm font-semibold">{title}</span>
          {hint && <span className="text-xs text-muted-foreground">{hint}</span>}
        </span>
      </button>
      <input
        id={inputId}
        ref={inputRef}
        type="file"
        multiple
        accept={accept}
        className="sr-only"
        tabIndex={-1}
        aria-hidden="true"
        onChange={(event) => {
          emit(event.target.files);
          event.target.value = '';
        }}
      />
    </>
  );
}

export { UploadZone };
