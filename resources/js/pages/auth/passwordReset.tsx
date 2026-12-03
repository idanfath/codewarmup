import type { ReactNode } from 'react';

import { AuthSwitch } from '@/features/auth/components/auth-parts';
import { ResetPasswordForm } from '@/features/auth/components/reset-password-form';
import type { PasswordRules } from '@/features/auth/lib/password-strength';
import AuthLayout from '@/layout/AuthLayout';
import { login } from '@/routes';

interface PasswordResetPageProps {
    token: string;
    email: string;
    passwordRules?: PasswordRules;
}

const PasswordReset = ({
    token,
    email,
    passwordRules,
}: PasswordResetPageProps) => (
    <ResetPasswordForm
        token={token}
        email={email}
        passwordRules={passwordRules}
    />
);

PasswordReset.layout = (page: ReactNode) => (
    <AuthLayout
        title="Buat password baru"
        heading="Buat password baru"
        description="Setelah ini kamu bisa langsung masuk dengan password baru."
        footer={
            <AuthSwitch prompt="Tidak jadi?" href={login.url()}>
                Kembali masuk
            </AuthSwitch>
        }
    >
        {page}
    </AuthLayout>
);

export default PasswordReset;
