import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';
import {
    AuthDivider,
    AuthSwitch,
    GoogleButton,
    authLinkClass,
} from '@/features/auth/components/auth-parts';
import AuthLayout, { authBrand } from '@/layout/AuthLayout';
import { sentenceCase } from '@/lib/utils';
import { register } from '@/routes';
import auth from '@/routes/auth';
import login from '@/routes/login';
import password from '@/routes/password';

const Login = () => (
    <Form
        action={login.submit.url()}
        method="post"
        resetOnError={['password']}
        className="flex flex-col gap-5"
    >
        {({ errors, processing }) => (
            <>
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
                        aria-invalid={!!errors.email}
                    />
                    <FieldError>{sentenceCase(errors.email)}</FieldError>
                </Field>

                <Field data-invalid={!!errors.password}>
                    <FieldLabel htmlFor="password">Password</FieldLabel>
                    <PasswordInput
                        id="password"
                        name="password"
                        autoComplete="current-password"
                        placeholder="Password kamu"
                        required
                        aria-invalid={!!errors.password}
                    />
                    <FieldError>{sentenceCase(errors.password)}</FieldError>
                </Field>

                <div className="flex items-center justify-between gap-3">
                    <label className="flex cursor-pointer items-center gap-2 text-sm text-muted-foreground select-none">
                        <Checkbox name="remember" value="1" />
                        Ingat saya
                    </label>
                    <Link
                        href={password.forgot.url()}
                        className={authLinkClass}
                    >
                        Lupa password?
                    </Link>
                </div>

                <Button type="submit" className="w-full" disabled={processing}>
                    {processing ? 'Memproses…' : 'Masuk'}
                </Button>

                <AuthDivider />

                <GoogleButton
                    onClick={() =>
                        window.location.assign(auth.google.redirect.url())
                    }
                    disabled={processing}
                >
                    Masuk dengan Google
                </GoogleButton>
            </>
        )}
    </Form>
);

Login.layout = (page: ReactNode) => (
    <AuthLayout
        title="Masuk"
        heading="Masuk"
        description="Selamat datang kembali."
        brand={authBrand.login}
        footer={
            <AuthSwitch prompt="Belum punya akun?" href={register.url()}>
                Daftar
            </AuthSwitch>
        }
    >
        {page}
    </AuthLayout>
);

export default Login;
