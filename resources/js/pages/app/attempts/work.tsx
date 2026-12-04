import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { WorkPage } from '@/features/attempt/components/work-page';
import type { WorkPageProps } from '@/features/attempt/types';
import AppLayout from '@/layout/AppLayout';

const Work: InertiaPageWithLayout<WorkPageProps> = (props) => (
    <>
        <Head title={props.problem.title} />
        <WorkPage {...props} />
    </>
);

Work.layout = (page: ReactNode) => (
    <AppLayout focus mobileFullscreen>
        {page}
    </AppLayout>
);

export default Work;
