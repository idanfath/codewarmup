import type { UserRole } from './enum';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    avatar_url?: string | null;
    email_verified_at: string | null;
    terms_accepted_at?: string | null;
    role: UserRole;
    is_banned?: boolean;
    /** IANA zone reported by the browser; null until the first app page. */
    timezone?: string | null;
    /** Tester (demo) mode is on: no daily generate or review chat limit. */
    tester_active?: boolean;
    tester_until?: string | null;
    created_at: string;
    updated_at: string;
};

export type Auth = {
    user: User;
    unread_notifications_count?: number;
};
