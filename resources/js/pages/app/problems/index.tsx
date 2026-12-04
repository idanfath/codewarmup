import type { ReactNode } from 'react';

import { ProblemsPage } from '@/features/problems/components/problems-page';
import type { ProblemListItem } from '@/features/problems/types';
import AppLayout from '@/layout/AppLayout';

const ProblemsIndex: InertiaPageWithLayout<{
  problems: ProblemListItem[];
  runningAttemptUrl: string | null;
}> = ({ problems, runningAttemptUrl }) => (
  <ProblemsPage problems={problems} runningAttemptUrl={runningAttemptUrl} />
);

ProblemsIndex.layout = (page: ReactNode) => (
  <AppLayout title="Soal Saya">{page}</AppLayout>
);

export default ProblemsIndex;
