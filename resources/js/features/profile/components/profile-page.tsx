import { Link } from '@inertiajs/react';

import { AppPage } from '@/components/layout/app-page';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type { ProfilePageProps } from '@/features/profile/types';
import app from '@/routes/app';

import { ProfileHeader } from './profile-header';

/** Read-only profile. Editing lives in Pengaturan. */
export function ProfilePage({ profile, is_owner }: ProfilePageProps) {
  return (
    <AppPage>
      <Card className="flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <ProfileHeader profile={profile} isOwner={is_owner} />
        {is_owner && (
          <Button asChild variant="outline">
            <Link href={app.settings()}>Edit di Pengaturan</Link>
          </Button>
        )}
      </Card>
    </AppPage>
  );
}
