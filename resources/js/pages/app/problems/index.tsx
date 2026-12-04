import type { ReactNode } from 'react';

import type { ActiveGeneration } from '@/features/generation/types';
import { ProblemsPage } from '@/features/problems/components/problems-page';
import type { ProblemListItem } from '@/features/problems/types';
import AppLayout from '@/layout/AppLayout';

const ProblemsIndex: InertiaPageWithLayout<{
  problems: ProblemListItem[];
  runningAttemptUrl: string | null;
  activeGeneration: ActiveGeneration | null;
}> = ({ problems, runningAttemptUrl, activeGeneration }) => (
  <ProblemsPage
    problems={problems}
    runningAttemptUrl={runningAttemptUrl}
    activeGeneration={activeGeneration}
  />
);

ProblemsIndex.layout = (page: ReactNode) => (
  <AppLayout title="Soal Saya">{page}</AppLayout>
);

export default ProblemsIndex;
