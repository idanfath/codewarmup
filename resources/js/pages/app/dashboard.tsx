import type { ReactNode } from 'react';

import { DashboardPage } from '@/features/dashboard/components/dashboard-page';
import type { DashboardData } from '@/features/dashboard/types';
import AppLayout from '@/layout/AppLayout';

const Dashboard: InertiaPageWithLayout<{
  dashboard: DashboardData;
}> = ({ dashboard }) => {
  return <DashboardPage data={dashboard} />;
};

Dashboard.layout = (page: ReactNode) => (
  <AppLayout title="Dashboard">{page}</AppLayout>
);

export default Dashboard;
