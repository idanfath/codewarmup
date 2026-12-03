import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import app from '@/routes/app';

type DeleteAccountDialogProps = {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  hasPassword: boolean;
};

export function DeleteAccountDialog({
  open,
  onOpenChange,
  hasPassword,
}: DeleteAccountDialogProps) {
  const form = useForm({ password: '', confirmation: '' });
  const field = hasPassword ? 'password' : 'confirmation';
  const ready = hasPassword
    ? form.data.password.length > 0
    : form.data.confirmation === 'HAPUS';

  const handleOpenChange = (next: boolean) => {
    if (!next) {
      form.reset();
      form.clearErrors();
    }

    onOpenChange(next);
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.delete(app.settings.destroy.url(), { preserveScroll: true });
  };

  return (
    <AlertDialog open={open} onOpenChange={handleOpenChange}>
      <AlertDialogContent>
        <form onSubmit={submit} className="flex flex-col gap-4">
          <AlertDialogHeader>
            <AlertDialogTitle>Hapus akun?</AlertDialogTitle>
            <AlertDialogDescription>
              Semua soal, attempt, review, dan file materi kamu ikut terhapus
              permanen. Tindakan ini tidak bisa dibatalkan.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <Field data-invalid={Boolean(form.errors[field])}>
            <FieldLabel htmlFor="delete-confirm" className="font-medium">
              {hasPassword ? 'Masukkan password untuk melanjutkan' : 'Ketik HAPUS untuk melanjutkan'}
            </FieldLabel>
            <Input
              id="delete-confirm"
              type={hasPassword ? 'password' : 'text'}
              autoComplete={hasPassword ? 'current-password' : 'off'}
              value={hasPassword ? form.data.password : form.data.confirmation}
              onChange={(event) => form.setData(field, event.target.value)}
              aria-invalid={Boolean(form.errors[field])}
            />
            <FieldError>{form.errors[field]}</FieldError>
          </Field>
          <AlertDialogFooter>
            <AlertDialogCancel type="button">Batal</AlertDialogCancel>
            <Button
              type="submit"
              variant="destructive"
              disabled={!ready || form.processing}
            >
              {form.processing ? 'Menghapus...' : 'Hapus akun'}
            </Button>
          </AlertDialogFooter>
        </form>
      </AlertDialogContent>
    </AlertDialog>
  );
}
