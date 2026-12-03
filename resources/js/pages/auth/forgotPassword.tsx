import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { AuthSwitch } from '@/features/auth/components/auth-parts';
import AuthLayout from '@/layout/AuthLayout';
import { sentenceCase } from '@/lib/utils';
import { login } from '@/routes';
import password from '@/routes/password';

const COOLDOWN_MS = 60_000;
const STORAGE_KEY = 'lastPasswordResetRequest';

function readLastSent(): number | null {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);

        return stored ? parseInt(stored, 10) : null;
    } catch {
        return null;
    }
}

const ForgotPassword = () => {
    const { data, setData, post, processing, errors } = useForm({ email: '' });
    // Read after mount so the server and first client render match.
    const [lastSentTime, setLastSentTime] = useState<number | null>(null);

    useEffect(() => {
        const stored = readLastSent();

        if (stored !== null && Date.now() - stored < COOLDOWN_MS) {
            // eslint-disable-next-line react-hooks/set-state-in-effect
            setLastSentTime(stored);
        }
    }, []);

    useEffect(() => {
        if (lastSentTime === null) {
            return;
        }

        const timer = window.setTimeout(
            () => setLastSentTime(null),
            Math.max(0, COOLDOWN_MS - (Date.now() - lastSentTime)),
        );

        return () => window.clearTimeout(timer);
    }, [lastSentTime]);

    const isCooldownActive = lastSentTime !== null;

    function handleSubmit(e: FormEvent<HTMLFormElement>) {
        e.preventDefault();
        post(password.forgot.submit.url(), {
            onSuccess: () => {
                const now = Date.now();
                setLastSentTime(now);

                try {
                    localStorage.setItem(STORAGE_KEY, now.toString());
                } catch {
                    // storage blocked: the cooldown just won't survive a reload
                }
            },
        });
    }

    return (
        <form onSubmit={handleSubmit} className="flex flex-col gap-5">
            <Field data-invalid={!!errors.email}>
                <FieldLabel htmlFor="email">Email</FieldLabel>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    placeholder="nama@student.ac.id"
                    required
                    autoFocus
                    value={data.email}
                    onChange={(e) => setData('email', e.currentTarget.value)}
                    aria-invalid={!!errors.email}
                />
                <FieldDescription>
                    {isCooldownActive
                        ? 'Link sudah dikirim. Cek inbox atau folder spam. Kamu bisa minta lagi dalam satu menit.'
                        : 'Pakai email yang terdaftar di CodeWarmup.'}
                </FieldDescription>
                <FieldError>{sentenceCase(errors.email)}</FieldError>
            </Field>

            <Button
                type="submit"
                className="w-full"
                disabled={processing || isCooldownActive}
            >
                {processing ? 'Mengirim…' : 'Kirim link reset'}
            </Button>
        </form>
    );
};

ForgotPassword.layout = (page: ReactNode) => (
    <AuthLayout
        title="Lupa password"
        heading="Lupa password"
        description="Masukkan email akunmu. Kami kirim link untuk membuat password baru."
        footer={
            <AuthSwitch prompt="Sudah ingat?" href={login.url()}>
                Kembali masuk
            </AuthSwitch>
        }
    >
        {page}
    </AuthLayout>
);

export default ForgotPassword;
