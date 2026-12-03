import { Form } from '@inertiajs/react';
import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldDescription, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { sentenceCase } from '@/lib/utils';
import app from '@/routes/app';

type PasswordFieldProps = {
  id: string;
  label: string;
  autoComplete: string;
  error?: string;
  description?: string;
};

function PasswordField({ id, label, autoComplete, error, description }: PasswordFieldProps) {
  const [visible, setVisible] = useState(false);

  return (
    <Field data-invalid={Boolean(error)}>
      <FieldLabel htmlFor={id} className="font-medium">
        {label}
      </FieldLabel>
      <div className="relative">
        <Input
          id={id}
          name={id}
          type={visible ? 'text' : 'password'}
          autoComplete={autoComplete}
          required
          aria-invalid={Boolean(error)}
          className="pr-11"
        />
        <button
          type="button"
          onClick={() => setVisible((value) => !value)}
          aria-label={visible ? 'Sembunyikan password' : 'Tampilkan password'}
          className="absolute top-1/2 right-2 grid size-7 -translate-y-1/2 place-items-center rounded-sm text-muted-foreground outline-none hover:text-foreground focus-visible:ring-3 focus-visible:ring-primary/20"
        >
          {visible ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
        </button>
      </div>
      {description && <FieldDescription>{description}</FieldDescription>}
      <FieldError>{sentenceCase(error)}</FieldError>
    </Field>
  );
}

type PasswordDialogProps = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  hasPassword: boolean;
};

export function PasswordDialog({ open, onOpenChange, hasPassword }: PasswordDialogProps) {
  const title = hasPassword ? 'Ubah password' : 'Atur password';

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="text-lg font-bold">{title}</DialogTitle>
          <DialogDescription>
            {hasPassword
              ? 'Pastikan password baru kuat dan belum pernah kamu pakai.'
              : 'Buat password supaya kamu juga bisa masuk dengan email.'}
          </DialogDescription>
        </DialogHeader>
        <Form
          action={app.account.password.url()}
          method="put"
          className="flex flex-col gap-4"
          options={{ preserveScroll: true }}
          resetOnSuccess
          onSuccess={() => onOpenChange(false)}
        >
          {({ errors, processing }) => (
            <>
              {hasPassword && (
                <PasswordField
                  id="current_password"
                  label="Password saat ini"
                  autoComplete="current-password"
                  error={errors.current_password}
                />
              )}
              <PasswordField
                id="password"
                label="Password baru"
                autoComplete="new-password"
                error={errors.password}
                description="Minimal 8 karakter. Kombinasikan huruf besar, angka, dan simbol."
              />
              <PasswordField
                id="password_confirmation"
                label="Konfirmasi password baru"
                autoComplete="new-password"
                error={errors.password_confirmation}
              />
              <DialogFooter className="pt-2">
                <Button
                  type="button"
                  variant="outline"
                  disabled={processing}
                  onClick={() => onOpenChange(false)}
                >
                  Batal
                </Button>
                <Button type="submit" disabled={processing}>
                  {processing ? 'Menyimpan...' : 'Simpan password'}
                </Button>
              </DialogFooter>
            </>
          )}
        </Form>
      </DialogContent>
    </Dialog>
  );
}
