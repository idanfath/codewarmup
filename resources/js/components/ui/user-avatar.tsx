import { User as UserIcon } from 'lucide-react';

import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { getAvatarData } from '@/lib/avatar';
import { cn } from '@/lib/utils';

type UserAvatarProps = {
    user: {
        name: string;
        avatar_url?: string | null;
        avatar?: string | null;
    };
    className?: string;
    size?: 'sm' | 'lg';
    fallbackType?: 'initials' | 'icon' | 'text' | 'default';
};

const sizeClasses = {
    sm: 'size-8',
    lg: 'size-28',
};

const iconSizes = {
    sm: 'size-4',
    lg: 'size-8',
};

const initialsSizes = {
    sm: 'text-xs',
    lg: 'text-3xl',
};

const textSizes = {
    sm: 'hidden',
    lg: 'text-xs font-medium text-muted-foreground select-none',
};

export function UserAvatar({
    user,
    className,
    size,
    fallbackType = 'default',
}: UserAvatarProps) {
    const avatarData = getAvatarData(user.name);
    const src = user.avatar_url || user.avatar;
    const sizeKey = size || 'sm';
    const showInitials =
        (fallbackType === 'default' || fallbackType === 'initials') &&
        avatarData !== null;

    return (
        <Avatar className={cn(size && sizeClasses[size], className)}>
            <AvatarImage
                src={src || undefined}
                alt={user.name}
                className="object-cover"
            />
            <AvatarFallback
                className={cn(
                    'bg-accent font-semibold text-accent-foreground select-none',
                    initialsSizes[sizeKey],
                )}
            >
                {fallbackType === 'text' && (
                    <div className="flex flex-col items-center justify-center gap-1.5 text-muted-foreground select-none">
                        <UserIcon className={iconSizes[sizeKey]} />
                        <span className={textSizes[sizeKey]}>
                            Belum ada foto
                        </span>
                    </div>
                )}
                {showInitials && avatarData.initials}
                {(fallbackType === 'icon' ||
                    (!showInitials && fallbackType !== 'text')) && (
                    <UserIcon className={iconSizes[sizeKey]} />
                )}
            </AvatarFallback>
        </Avatar>
    );
}
export default UserAvatar;
