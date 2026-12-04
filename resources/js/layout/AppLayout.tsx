import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppSidebar } from '@/components/layout/app-sidebar';
import { MobileAppBar } from '@/components/layout/mobile-app-bar';
import { MobileBottomNavigation } from '@/components/layout/mobile-bottom-navigation';
import { SidebarProvider } from '@/components/ui/sidebar';
import { TooltipProvider } from '@/components/ui/tooltip';
import { useRealtimeNotifications } from '@/features/notifications/hooks/use-realtime-notifications';
import { useSyncTimezone } from '@/hooks/use-sync-timezone';

import Layout from './Layout';

type AppLayoutProps = {
  title?: string;
  /** Focus screens (the code editor) start with the sidebar collapsed. */
  focus?: boolean;
  children: ReactNode;
};

export default function AppLayout({ title, focus = false, children }: AppLayoutProps) {
  useRealtimeNotifications();
  useSyncTimezone();

  return (
    <Layout>
      {title && <Head title={title} />}
      <TooltipProvider>
        <SidebarProvider
          defaultOpen={!focus}
          persist={!focus}
          className="bg-background"
        >
          <AppSidebar className="select-none" />
          <div className="flex min-w-0 flex-1 flex-col bg-background">
            <MobileAppBar />
            <main
              id="konten-utama"
              className="flex min-h-0 flex-1 flex-col px-4 py-4 pb-[calc(6rem+env(safe-area-inset-bottom))] md:px-6 md:py-10 md:pb-10"
            >
              <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col">
                {children}
              </div>
            </main>
          </div>
          <MobileBottomNavigation />
        </SidebarProvider>
      </TooltipProvider>
    </Layout>
  );
}
