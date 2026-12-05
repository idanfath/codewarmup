import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Textarea } from '@/components/ui/textarea';
import admin from '@/routes/admin';

import { formatNumber } from '../lib/format';

/** A notification to every user, or to the accounts with the given emails. */
export function SendNotificationForm({ userCount }: { userCount: number }) {
    const form = useForm({
        title: '',
        body: '',
        target: 'everyone' as 'everyone' | 'users',
        emails: '',
        action_url: '',
        action_label: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(admin.notifications.store.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <Field data-invalid={Boolean(form.errors.title)}>
                <FieldLabel htmlFor="notification-title">Judul</FieldLabel>
                <Input
                    id="notification-title"
                    value={form.data.title}
                    maxLength={120}
                    onChange={(event) =>
                        form.setData('title', event.target.value)
                    }
                    aria-invalid={Boolean(form.errors.title)}
                />
                <FieldError>{form.errors.title}</FieldError>
            </Field>
            <Field data-invalid={Boolean(form.errors.body)}>
                <FieldLabel htmlFor="notification-body">Isi pesan</FieldLabel>
                <Textarea
                    id="notification-body"
                    rows={4}
                    maxLength={2000}
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    aria-invalid={Boolean(form.errors.body)}
                />
                <FieldError>{form.errors.body}</FieldError>
            </Field>
            <Field>
                <FieldLabel>Penerima</FieldLabel>
                <RadioGroup
                    value={form.data.target}
                    onValueChange={(value) =>
                        form.setData('target', value as 'everyone' | 'users')
                    }
                    className="flex flex-wrap gap-4"
                >
                    <Label className="flex items-center gap-2 font-normal">
                        <RadioGroupItem value="everyone" />
                        Semua pengguna ({formatNumber(userCount)})
                    </Label>
                    <Label className="flex items-center gap-2 font-normal">
                        <RadioGroupItem value="users" />
                        Pengguna tertentu
                    </Label>
                </RadioGroup>
            </Field>
            {form.data.target === 'users' && (
                <Field data-invalid={Boolean(form.errors.emails)}>
                    <FieldLabel htmlFor="notification-emails">
                        Email penerima
                    </FieldLabel>
                    <Textarea
                        id="notification-emails"
                        rows={3}
                        placeholder="satu@contoh.com, dua@contoh.com"
                        value={form.data.emails}
                        onChange={(event) =>
                            form.setData('emails', event.target.value)
                        }
                        aria-invalid={Boolean(form.errors.emails)}
                    />
                    <FieldDescription>
                        Pisahkan dengan koma, spasi atau baris baru. Maksimal
                        200.
                    </FieldDescription>
                    <FieldError>{form.errors.emails}</FieldError>
                </Field>
            )}
            <div className="grid gap-4 md:grid-cols-[2fr_1fr]">
                <Field data-invalid={Boolean(form.errors.action_url)}>
                    <FieldLabel htmlFor="notification-url">
                        Link tombol (opsional)
                    </FieldLabel>
                    <Input
                        id="notification-url"
                        placeholder="/dashboard atau https://…"
                        value={form.data.action_url}
                        onChange={(event) =>
                            form.setData('action_url', event.target.value)
                        }
                        aria-invalid={Boolean(form.errors.action_url)}
                    />
                    <FieldError>{form.errors.action_url}</FieldError>
                </Field>
                <Field data-invalid={Boolean(form.errors.action_label)}>
                    <FieldLabel htmlFor="notification-label">
                        Label tombol
                    </FieldLabel>
                    <Input
                        id="notification-label"
                        placeholder="Buka"
                        maxLength={40}
                        value={form.data.action_label}
                        onChange={(event) =>
                            form.setData('action_label', event.target.value)
                        }
                        aria-invalid={Boolean(form.errors.action_label)}
                    />
                    <FieldError>{form.errors.action_label}</FieldError>
                </Field>
            </div>
            <Button
                type="submit"
                className="self-end"
                disabled={form.processing || !form.data.title.trim()}
            >
                {form.processing ? 'Mengirim...' : 'Kirim notifikasi'}
            </Button>
        </form>
    );
}
