import type { ReactNode } from 'react';

import { LegalDocument } from '@/features/legal/components/legal-document';
import { privacyPolicy } from '@/features/legal/content/privacy-policy';
import { termsOfService } from '@/features/legal/content/terms-of-service';
import Layout from '@/layout/Layout';
import legal from '@/routes/legal';

const PrivacyPolicy = () => (
    <LegalDocument
        content={privacyPolicy}
        related={{ title: termsOfService.title, href: legal.terms().url }}
    />
);

PrivacyPolicy.layout = (page: ReactNode) => <Layout>{page}</Layout>;

export default PrivacyPolicy;
