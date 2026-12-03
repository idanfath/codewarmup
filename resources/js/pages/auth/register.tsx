import type { ReactNode } from 'react';

import { AuthSwitch } from '@/features/auth/components/auth-parts';
import { RegisterForm } from '@/features/auth/components/register-form';
import type { PasswordRules } from '@/features/auth/lib/password-strength';
import AuthLayout, { authBrand } from '@/layout/AuthLayout';
import { login } from '@/routes';

const Register = ({ passwordRules }: { passwordRules?: PasswordRules }) => (
    <RegisterForm passwordRules={passwordRules} />
);

Register.layout = (page: ReactNode) => (
    <AuthLayout
        title="Daftar"
        heading="Buat akun"
        description="Butuh kurang dari satu menit."
        brand={authBrand.register}
        footer={
            <AuthSwitch prompt="Sudah punya akun?" href={login.url()}>
                Masuk
            </AuthSwitch>
        }
    >
        {page}
    </AuthLayout>
);

export default Register;
