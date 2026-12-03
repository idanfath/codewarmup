import type { ReactNode } from 'react';

import type { PendingGoogleUser } from '@/features/auth/components/google-consent-form';
import { GoogleConsentForm } from '@/features/auth/components/google-consent-form';
import AuthLayout, { authBrand } from '@/layout/AuthLayout';

interface GoogleConsentPageProps {
    pendingUser: PendingGoogleUser;
}

const GoogleConsent = ({ pendingUser }: GoogleConsentPageProps) => (
    <GoogleConsentForm pendingUser={pendingUser} />
);

GoogleConsent.layout = (page: ReactNode) => (
    <AuthLayout
        title="Selesaikan pendaftaran"
        heading="Selesaikan pendaftaran"
        description="Akunmu belum dibuat. Cek data dari Google, lalu setujui ketentuannya."
        brand={authBrand.register}
    >
        {page}
    </AuthLayout>
);

export default GoogleConsent;
