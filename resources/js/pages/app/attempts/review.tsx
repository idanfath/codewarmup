import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { ReviewPage } from '@/features/attempt/components/review-page';
import type { ReviewPageProps } from '@/features/attempt/types';
import AppLayout from '@/layout/AppLayout';

const Review: InertiaPageWithLayout<ReviewPageProps> = (props) => (
    <>
        <Head title={`Review: ${props.problem.title}`} />
        <ReviewPage {...props} />
    </>
);

Review.layout = (page: ReactNode) => <AppLayout>{page}</AppLayout>;

export default Review;
