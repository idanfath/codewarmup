import type { ReactNode } from 'react';

import { SettingsPage } from '@/features/settings/components/settings-page';
import type { SettingsPageProps } from '@/features/settings/types';
import AppLayout from '@/layout/AppLayout';

const Settings: InertiaPageWithLayout<SettingsPageProps> = (props) => {
  return <SettingsPage {...props} />;
};

Settings.layout = (page: ReactNode) => (
  <AppLayout title="Pengaturan">{page}</AppLayout>
);

export default Settings;
