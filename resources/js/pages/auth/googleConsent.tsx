import type { ReactNode } from 'react';
import type { PendingGoogleUser } from '@/features/auth/components/google-consent-form';
import { GoogleConsentForm } from '@/features/auth/components/google-consent-form';
import AuthLayout from '@/layout/AuthLayout';

interface GoogleConsentPageProps {
  pendingUser: PendingGoogleUser;
}

const GoogleConsent = ({ pendingUser }: GoogleConsentPageProps) => (
  <GoogleConsentForm pendingUser={pendingUser} />
);

GoogleConsent.layout = (page: ReactNode) => (
  <AuthLayout
    title="Konfirmasi Pendaftaran"
    heading="Selesaikan Pendaftaran"
    description="Tinjau informasi akun Google Anda dan setujui ketentuan layanan sebelum akun dibuat."
  >
    {page}
  </AuthLayout>
);

export default GoogleConsent;
