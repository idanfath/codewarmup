import { useForm } from '@inertiajs/react';
import { format, parseISO } from 'date-fns';
import { Sparkles } from 'lucide-react';
import type { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';
import admin from '@/routes/admin';

import type { AdminUser } from '../types';

/**
 * Tester (demo) mode: no daily generate quota and no review chat limit,
 * until the chosen day ends, or until switched off when no day is set.
 */
export function TesterForm({ user }: { user: AdminUser }) {
    const initialUntil = user.testerUntil
        ? format(parseISO(user.testerUntil), 'yyyy-MM-dd')
        : '';
    const form = useForm({ enabled: user.tester, until: initialUntil });
    const dirty =
        form.data.enabled !== user.tester || form.data.until !== initialUntil;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            until: data.enabled && data.until ? data.until : null,
        }));
        form.put(admin.users.tester.url(user.id), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <Field
                orientation="horizontal"
                className="items-center justify-between gap-4 rounded-lg bg-surface-warm p-3"
            >
                <div className="flex flex-col gap-0.5">
                    <FieldLabel
                        htmlFor="tester-enabled"
                        className="flex items-center gap-1.5"
                    >
                        <Sparkles
                            className="size-4 text-ember-text"
                            aria-hidden="true"
                        />
                        Mode penguji
                    </FieldLabel>
                    <FieldDescription>
                        Tanpa kuota generate harian dan batas chat review. Batas
                        per menit tetap berlaku, dan pemakaiannya tetap dicatat.
                    </FieldDescription>
                </div>
                <Switch
                    id="tester-enabled"
                    checked={form.data.enabled}
                    onCheckedChange={(checked) =>
                        form.setData('enabled', checked)
                    }
                />
            </Field>
            {form.data.enabled && (
                <Field data-invalid={Boolean(form.errors.until)}>
                    <FieldLabel htmlFor="tester-until">Aktif sampai</FieldLabel>
                    <div className="flex gap-2">
                        <div className="min-w-0 flex-1">
                            <DatePicker
                                id="tester-until"
                                value={form.data.until}
                                onChange={(value) =>
                                    form.setData('until', value)
                                }
                                minDate={
                                    new Date(new Date().setHours(0, 0, 0, 0))
                                }
                                placeholder="Tanpa batas waktu"
                            />
                        </div>
                        {form.data.until && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => form.setData('until', '')}
                            >
                                Hapus
                            </Button>
                        )}
                    </div>
                    <FieldDescription>
                        Kosongkan agar tetap aktif sampai dimatikan. Berakhir di
                        akhir hari yang dipilih.
                    </FieldDescription>
                    <FieldError>{form.errors.until}</FieldError>
                </Field>
            )}
            <Button
                type="submit"
                className="self-end"
                disabled={!dirty || form.processing}
            >
                {form.processing ? 'Menyimpan...' : 'Simpan'}
            </Button>
        </form>
    );
}
