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
import { Switch } from '@/components/ui/switch';
import admin from '@/routes/admin';

import type { AdminUser } from '../types';

/** Name, email and verification: the only account fields an admin edits. */
export function EditUserForm({ user }: { user: AdminUser }) {
    const form = useForm({
        name: user.name,
        email: user.email,
        verified: user.verified,
    });
    const dirty =
        form.data.name !== user.name ||
        form.data.email !== user.email ||
        form.data.verified !== user.verified;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(admin.users.update.url(user.id), { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <Field data-invalid={Boolean(form.errors.name)}>
                <FieldLabel htmlFor="user-name">Nama</FieldLabel>
                <Input
                    id="user-name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    aria-invalid={Boolean(form.errors.name)}
                />
                <FieldError>{form.errors.name}</FieldError>
            </Field>
            <Field data-invalid={Boolean(form.errors.email)}>
                <FieldLabel htmlFor="user-email">Email</FieldLabel>
                <Input
                    id="user-email"
                    type="email"
                    value={form.data.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                    aria-invalid={Boolean(form.errors.email)}
                />
                <FieldError>{form.errors.email}</FieldError>
            </Field>
            <Field
                orientation="horizontal"
                className="items-center justify-between gap-4 rounded-lg bg-surface-warm p-3"
            >
                <div className="flex flex-col gap-0.5">
                    <FieldLabel htmlFor="user-verified">
                        Email terverifikasi
                    </FieldLabel>
                    <FieldDescription>
                        Nyalakan untuk memverifikasi akun ini secara manual.
                    </FieldDescription>
                </div>
                <Switch
                    id="user-verified"
                    checked={form.data.verified}
                    onCheckedChange={(checked) =>
                        form.setData('verified', checked)
                    }
                />
            </Field>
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
