import type { ReactNode } from 'react';

import { GenerationPage } from '@/features/generation/components/generation-page';
import type { Generation } from '@/features/generation/types';
import AppLayout from '@/layout/AppLayout';

const GenerationShow: InertiaPageWithLayout<{ generation: Generation }> = ({
    generation,
}) => <GenerationPage generation={generation} />;

GenerationShow.layout = (page: ReactNode) => (
    <AppLayout title="Generate soal" mobileFullscreen>
        {page}
    </AppLayout>
);

export default GenerationShow;
