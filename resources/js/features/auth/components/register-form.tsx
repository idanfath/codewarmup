import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';
import {
    AuthDivider,
    GoogleButton,
} from '@/features/auth/components/auth-parts';
import { PasswordStrengthMeter } from '@/features/auth/components/password-strength-meter';
import { TermsConsentField } from '@/features/auth/components/terms-consent-field';
import {
    defaultPasswordRules,
    passwordHint,
} from '@/features/auth/lib/password-strength';
import type { PasswordRules } from '@/features/auth/lib/password-strength';
import { sentenceCase } from '@/lib/utils';
import auth from '@/routes/auth';
import register from '@/routes/register';

export function RegisterForm({
    passwordRules = defaultPasswordRules,
}: {
    passwordRules?: PasswordRules;
}) {
    const { data, setData, post, processing, errors, setError, clearErrors } =
        useForm({
            name: '',
            email: '',
            password: '',
            terms: false,
        });

    const [googleProcessing, setGoogleProcessing] = useState(false);
    const isBusy = processing || googleProcessing;

    function handleSubmit(e: FormEvent<HTMLFormElement>) {
        e.preventDefault();
        clearErrors();
        post(register.submit.url(), { onError: () => setData('password', '') });
    }

    function handleGoogleRegister() {
        clearErrors();
        router.post(
            auth.google.register.url(),
            { terms: data.terms },
            {
                onStart: () => setGoogleProcessing(true),
                onError: (pageErrors) => {
                    if (typeof pageErrors.terms === 'string') {
                        setError('terms', pageErrors.terms);
                    }
                },
                onFinish: () => setGoogleProcessing(false),
            },
        );
    }

    return (
        <form onSubmit={handleSubmit} className="flex flex-col gap-5">
            <Field data-invalid={!!errors.name}>
                <FieldLabel htmlFor="name">Nama</FieldLabel>
                <Input
                    id="name"
                    name="name"
                    autoComplete="name"
                    placeholder="Nama lengkap"
                    required
                    autoFocus
                    value={data.name}
                    onChange={(e) => setData('name', e.currentTarget.value)}
                    disabled={isBusy}
                    aria-invalid={!!errors.name}
                />
                <FieldError>{sentenceCase(errors.name)}</FieldError>
            </Field>

            <Field data-invalid={!!errors.email}>
                <FieldLabel htmlFor="email">Email</FieldLabel>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    placeholder="nama@student.ac.id"
                    required
                    value={data.email}
                    onChange={(e) => setData('email', e.currentTarget.value)}
                    disabled={isBusy}
                    aria-invalid={!!errors.email}
                />
                <FieldError>{sentenceCase(errors.email)}</FieldError>
            </Field>

            <Field data-invalid={!!errors.password}>
                <FieldLabel htmlFor="password">Password</FieldLabel>
                <PasswordInput
                    id="password"
                    name="password"
                    autoComplete="new-password"
                    placeholder={`Minimal ${passwordRules.min} karakter`}
                    required
                    value={data.password}
                    onChange={(e) => setData('password', e.currentTarget.value)}
                    disabled={isBusy}
                    aria-invalid={!!errors.password}
                    aria-describedby="password-hint"
                />
                <FieldDescription id="password-hint">
                    {passwordHint(passwordRules)}
                </FieldDescription>
                <PasswordStrengthMeter
                    value={data.password}
                    min={passwordRules.min}
                />
                <FieldError>{sentenceCase(errors.password)}</FieldError>
            </Field>

            <TermsConsentField
                id="register-terms"
                checked={data.terms}
                onCheckedChange={(checked) => {
                    setData('terms', checked);

                    if (checked) {
                        clearErrors('terms');
                    }
                }}
                error={errors.terms}
                disabled={isBusy}
            />

            <Button type="submit" className="w-full" disabled={isBusy}>
                {processing ? 'Memproses…' : 'Buat akun'}
            </Button>

            <AuthDivider />

            <GoogleButton onClick={handleGoogleRegister} disabled={isBusy}>
                {googleProcessing ? 'Menghubungkan…' : 'Daftar dengan Google'}
            </GoogleButton>
        </form>
    );
}
