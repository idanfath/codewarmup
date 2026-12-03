import type { ReactNode } from 'react';
import { RegisterForm } from '@/features/auth/components/register-form';
import AuthLayout from '@/layout/AuthLayout';
import { login } from '@/routes';

const Register = () => <RegisterForm />;

Register.layout = (page: ReactNode) => (
  <AuthLayout
    title="Register"
    heading="Buat Akun Baru"
    description="Silahkan isi formulir di bawah ini untuk membuat akun baru Anda."
    footer={
      <p>
        Sudah punya akun?{' '}
        <a
          href={login.url()}
          className="font-semibold text-primary hover:underline"
        >
          Masuk
        </a>
      </p>
    }
  >
    {page}
  </AuthLayout>
);

export default Register;
