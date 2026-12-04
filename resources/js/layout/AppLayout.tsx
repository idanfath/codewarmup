import { Head, usePage } from '@inertiajs/react';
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
  /** Focus screens (the code editor) start with the sidebar collapsed and remember it apart from other pages. */
  focus?: boolean;
  /** Below md the page owns the whole screen: no app bar, no bottom nav, no padding. */
  mobileFullscreen?: boolean;
  children: ReactNode;
};

export default function AppLayout({ title, focus = false, mobileFullscreen = false, children }: AppLayoutProps) {
  useRealtimeNotifications();
  useSyncTimezone();
  const { sidebarOpen, focusSidebarOpen } = usePage().props;

  return (
    <Layout>
      {title && <Head title={title} />}
      <TooltipProvider>
        <SidebarProvider
          defaultOpen={focus ? focusSidebarOpen : sidebarOpen}
          cookieName={focus ? 'sidebar_state_focus' : 'sidebar_state'}
          className="bg-background"
        >
          <AppSidebar className="select-none" />
          <div className="flex min-w-0 flex-1 flex-col bg-background">
            {!mobileFullscreen && <MobileAppBar />}
            <main
              id="konten-utama"
              className={cn(
                'flex min-h-0 flex-1 flex-col md:px-6',
                // Focus screens fill the viewport, so they keep the padding small.
                focus ? 'md:py-6' : 'md:py-10 md:pb-10',
                mobileFullscreen ? 'max-md:p-0' : 'px-4 py-4 pb-[calc(6rem+env(safe-area-inset-bottom))]',
              )}
            >
              <div className={cn('mx-auto flex w-full flex-1 flex-col', focus ? 'md:max-w-[100rem]' : 'max-w-6xl')}>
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
