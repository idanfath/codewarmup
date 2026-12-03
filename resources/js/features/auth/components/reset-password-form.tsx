import { Form } from '@inertiajs/react';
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
import { PasswordStrengthMeter } from '@/features/auth/components/password-strength-meter';
import {
    defaultPasswordRules,
    passwordHint,
} from '@/features/auth/lib/password-strength';
import type { PasswordRules } from '@/features/auth/lib/password-strength';
import { sentenceCase } from '@/lib/utils';
import password from '@/routes/password';

interface ResetPasswordFormProps {
    token: string;
    email: string;
    passwordRules?: PasswordRules;
}

export function ResetPasswordForm({
    token,
    email,
    passwordRules = defaultPasswordRules,
}: ResetPasswordFormProps) {
    const [value, setValue] = useState('');

    return (
        <Form
            action={password.reset.submit.url()}
            method="post"
            resetOnError={['password', 'password_confirmation']}
            className="flex flex-col gap-5"
        >
            {({ errors, processing }) => (
                <>
                    <input type="hidden" name="token" value={token} />

                    <Field data-invalid={!!errors.email}>
                        <FieldLabel htmlFor="email">Email</FieldLabel>
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            autoComplete="email"
                            defaultValue={email}
                            readOnly={!!email}
                            required
                            className={
                                email
                                    ? 'bg-muted text-muted-foreground'
                                    : undefined
                            }
                            aria-invalid={!!errors.email}
                        />
                        <FieldError>{sentenceCase(errors.email)}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.password}>
                        <FieldLabel htmlFor="password">
                            Password baru
                        </FieldLabel>
                        <PasswordInput
                            id="password"
                            name="password"
                            autoComplete="new-password"
                            placeholder={`Minimal ${passwordRules.min} karakter`}
                            required
                            autoFocus
                            onChange={(e) => setValue(e.currentTarget.value)}
                            aria-invalid={!!errors.password}
                            aria-describedby="password-hint"
                        />
                        <FieldDescription id="password-hint">
                            {passwordHint(passwordRules)}
                        </FieldDescription>
                        <PasswordStrengthMeter
                            value={value}
                            min={passwordRules.min}
                        />
                        <FieldError>{sentenceCase(errors.password)}</FieldError>
                    </Field>

                    <Field data-invalid={!!errors.password_confirmation}>
                        <FieldLabel htmlFor="password_confirmation">
                            Ulangi password baru
                        </FieldLabel>
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            autoComplete="new-password"
                            placeholder="Ketik sekali lagi"
                            required
                            aria-invalid={!!errors.password_confirmation}
                        />
                        <FieldError>
                            {sentenceCase(errors.password_confirmation)}
                        </FieldError>
                    </Field>

                    <Button
                        type="submit"
                        className="w-full"
                        disabled={processing}
                    >
                        {processing ? 'Menyimpan…' : 'Simpan password baru'}
                    </Button>
                </>
            )}
        </Form>
    );
}
