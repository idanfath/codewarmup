import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { TermsConsentField } from '@/features/auth/components/terms-consent-field';
import asset from '@/lib/assets';
import { sentenceCase } from '@/lib/utils';
import auth from '@/routes/auth';
import register from '@/routes/register';

export function RegisterForm() {
  const { data, setData, post, processing, errors, setError, clearErrors } =
    useForm({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      terms: false,
    });

  const [googleProcessing, setGoogleProcessing] = useState(false);
  const isBusy = processing || googleProcessing;

  function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    clearErrors();
    post(register.submit.url());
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
    <form onSubmit={handleSubmit} className="w-full max-w-xl p-6">
      <Field className="mb-4" data-invalid={!!errors.name}>
        <FieldLabel htmlFor="name">Nama</FieldLabel>
        <Input
          id="name"
          name="name"
          autoComplete="name"
          placeholder="John Doe"
          value={data.name}
          onChange={(e) => setData('name', e.currentTarget.value)}
          disabled={isBusy}
          aria-invalid={!!errors.name}
          mobileLarge
        />
        <FieldError>{sentenceCase(errors.name)}</FieldError>
      </Field>

      <Field className="mb-4" data-invalid={!!errors.email}>
        <FieldLabel htmlFor="email">Email</FieldLabel>
        <Input
          id="email"
          name="email"
          type="email"
          autoComplete="email"
          placeholder="example@email.com"
          value={data.email}
          onChange={(e) => setData('email', e.currentTarget.value)}
          disabled={isBusy}
          aria-invalid={!!errors.email}
          mobileLarge
        />
        <FieldError>{sentenceCase(errors.email)}</FieldError>
      </Field>

      <Field className="mb-4" data-invalid={!!errors.password}>
        <FieldLabel htmlFor="password">Password</FieldLabel>
        <Input
          id="password"
          name="password"
          type="password"
          autoComplete="new-password"
          placeholder="••••••••"
          value={data.password}
          onChange={(e) => setData('password', e.currentTarget.value)}
          disabled={isBusy}
          aria-invalid={!!errors.password}
          mobileLarge
        />
        <FieldError>{sentenceCase(errors.password)}</FieldError>
      </Field>

      <Field className="mb-4" data-invalid={!!errors.password_confirmation}>
        <FieldLabel htmlFor="password_confirmation">
          Konfirmasi Password
        </FieldLabel>
        <Input
          id="password_confirmation"
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          placeholder="••••••••"
          value={data.password_confirmation}
          onChange={(e) =>
            setData('password_confirmation', e.currentTarget.value)
          }
          disabled={isBusy}
          aria-invalid={!!errors.password_confirmation}
          mobileLarge
        />
        <FieldError>{sentenceCase(errors.password_confirmation)}</FieldError>
      </Field>

      <TermsConsentField
        id="register-terms"
        className="mb-4"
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

      <Button
        type="submit"
        className="w-full"
        disabled={isBusy}
        mobileLarge
      >
        {processing ? 'Memproses...' : 'Daftar'}
      </Button>

      <div className="my-4 flex items-center gap-2">
        <hr className="flex-1 border-t border-neutral-300 dark:border-neutral-700" />
        <span className="text-sm text-neutral-500 dark:text-neutral-400">
          atau
        </span>
        <hr className="flex-1 border-t border-neutral-300 dark:border-neutral-700" />
      </div>

      <Button
        type="button"
        variant="outline"
        className="mt-4 flex w-full items-center justify-center gap-2"
        onClick={handleGoogleRegister}
        disabled={isBusy}
        mobileLarge
      >
        <img
          src={asset('assets/icons/google-color.svg')}
          alt="Google Icon"
          className="h-5 w-5"
        />
        {googleProcessing ? 'Menghubungkan...' : 'Daftar dengan Google'}
      </Button>
    </form>
  );
}
