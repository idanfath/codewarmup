import { Badge } from '@/components/ui/badge';

import type { AdminUser } from '../types';

/** Role, ban, tester and verification state as small badges. */
export function UserBadges({ user }: { user: AdminUser }) {
    return (
        <span className="flex flex-wrap gap-1">
            {user.role === 'admin' && (
                <Badge variant="neutral" size="sm">
                    Admin
                </Badge>
            )}
            {user.banned && (
                <Badge variant="destructive" size="sm">
                    Diblokir
                </Badge>
            )}
            {user.tester && (
                <Badge variant="accent" size="sm">
                    Penguji
                </Badge>
            )}
            {!user.verified && (
                <Badge variant="warning" size="sm">
                    Belum verifikasi
                </Badge>
            )}
        </span>
    );
}
