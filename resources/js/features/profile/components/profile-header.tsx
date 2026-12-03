import { Mail } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { UserAvatar } from '@/components/ui/user-avatar';
import { getUserRoleLabel } from '@/types/enum';

import type { Profile } from '../types';

type ProfileHeaderProps = {
  profile: Profile;
  isOwner: boolean;
};

function ProfileHeader({ profile, isOwner }: ProfileHeaderProps) {
  return (
    <div className="flex items-center gap-4">
      <UserAvatar
        user={{ name: profile.name, avatar_url: profile.avatar_url }}
        className="size-16 shrink-0 text-xl sm:size-20"
      />
      <div className="flex min-w-0 flex-col gap-1">
        <div className="flex flex-wrap items-center gap-2">
          <h1 className="font-heading text-xl font-bold tracking-tight">
            {profile.name}
          </h1>
          {profile.role && (
            <Badge variant="neutral">{getUserRoleLabel(profile.role)}</Badge>
          )}
        </div>
        {isOwner && profile.email && (
          <p className="flex items-center gap-2 text-sm text-muted-foreground">
            <Mail className="size-3.5 shrink-0" aria-hidden="true" />
            <span className="truncate">{profile.email}</span>
          </p>
        )}
      </div>
    </div>
  );
}

export { ProfileHeader };
