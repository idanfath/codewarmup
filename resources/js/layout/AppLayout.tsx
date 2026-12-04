import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppSidebar } from '@/components/layout/app-sidebar';
import { MobileAppBar } from '@/components/layout/mobile-app-bar';
import { MobileBottomNavigation } from '@/components/layout/mobile-bottom-navigation';
import { SidebarProvider } from '@/components/ui/sidebar';
import { TooltipProvider } from '@/components/ui/tooltip';
import { useRealtimeNotifications } from '@/features/notifications/hooks/use-realtime-notifications';
import { useSyncTimezone } from '@/hooks/use-sync-timezone';
import { cn } from '@/lib/utils';

import Layout from './Layout';

type AppLayoutProps = {
  title?: string;
  /** Focus screens (the code editor) start with the sidebar collapsed. */
  focus?: boolean;
  /** Below md the page owns the whole screen: no app bar, no bottom nav, no padding. */
  mobileFullscreen?: boolean;
  children: ReactNode;
};

export default function AppLayout({ title, focus = false, mobileFullscreen = false, children }: AppLayoutProps) {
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
            {!mobileFullscreen && <MobileAppBar />}
            <main
              id="konten-utama"
              className={cn(
                'flex min-h-0 flex-1 flex-col md:px-6 md:py-10 md:pb-10',
                mobileFullscreen ? 'max-md:p-0' : 'px-4 py-4 pb-[calc(6rem+env(safe-area-inset-bottom))]',
              )}
            >
              <div className={cn('mx-auto flex w-full flex-1 flex-col', !mobileFullscreen && 'max-w-6xl', mobileFullscreen && 'md:max-w-6xl')}>
                {children}
              </div>
            </main>
          </div>
          {!mobileFullscreen && <MobileBottomNavigation />}
        </SidebarProvider>
      </TooltipProvider>
    </Layout>
  );
}
