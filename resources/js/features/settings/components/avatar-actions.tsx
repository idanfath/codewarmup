
import type { ChangeEvent, RefObject } from 'react';
import { Button } from '@/components/ui/button';

type AvatarActionsProps = {
  fileInputRef: RefObject<HTMLInputElement | null>;
  processing: boolean;
  canRemove: boolean;
  selectionError?: string | null;
  onSelect: (event: ChangeEvent<HTMLInputElement>) => void;
  onRemove: () => void;
};

function AvatarActions({
  fileInputRef,
  processing,
  canRemove,
  selectionError,
  onSelect,
  onRemove,
}: AvatarActionsProps) {
  return (
    <div className="grid gap-2">
      <div className="flex flex-wrap items-center gap-2">
        <Button
          type="button"
          variant="outline"
          onClick={() => fileInputRef.current?.click()}
          disabled={processing}
        >
          Ganti foto
        </Button>
        {canRemove && (
          <Button
            type="button"
            variant="ghost"
            onClick={onRemove}
            disabled={processing}
          >
            Hapus
          </Button>
        )}
        <input
          ref={fileInputRef}
          type="file"
          accept="image/jpeg,image/png,image/webp"
          className="hidden"
          onChange={onSelect}
        />
      </div>
      {selectionError && (
        <p className="text-sm text-destructive" aria-live="polite">
          {selectionError}
        </p>
      )}
    </div>
  );
}

export { AvatarActions };
