import { Link } from '@inertiajs/react';
import * as React from 'react';

import { cn } from '@/lib/utils';
import { home } from '@/routes';

/**
 * - `lockup`: mark + "CodeWarmup" wordmark (default)
 * - `mark`: the `< flame >` mark only
 * - `icon`: rounded-square app icon on ink, same in every theme
 */
export type LogoType = 'lockup' | 'mark' | 'icon';

/**
 * Which surface the logo sits on.
 * - `auto`: follows the theme (light page -> on-light file, dark page -> on-dark)
 * - `inverse`: the opposite of the theme, for dark bands such as `bg-foreground`
 * - `light` / `dark`: fixed
 */
export type LogoSurface = 'auto' | 'inverse' | 'light' | 'dark';

interface LogoProps extends Omit<React.ComponentProps<typeof Link>, 'size'> {
    type?: LogoType;
    surface?: LogoSurface;
    size?: 'small' | 'medium' | 'large';
    imageClassName?: string;
}

const sizeClass = {
    small: 'h-6',
    medium: 'h-8',
    large: 'h-10',
};

// Served locally from public/assets/logo/ for now. To move them to the CDN
// later, upload the same files to assets/logo/ on R2 and return
// asset(path) instead of `/${path}`.
function logoFile(type: LogoType, on: 'light' | 'dark'): string {
    const name =
        type === 'icon' ? 'codewarmup-icon' : `codewarmup-${type}-on-${on}`;

    return `/assets/logo/${name}.svg`;
}

function Logo({
    className,
    imageClassName,
    type = 'lockup',
    surface = 'auto',
    size = 'medium',
    href = home.url(),
    ...props
}: LogoProps) {
    const appName = import.meta.env.VITE_APP_NAME || 'CodeWarmup';
    const imgClass = cn('w-auto', sizeClass[size], imageClassName);

    let images: React.ReactNode;

    if (type === 'icon' || surface === 'light' || surface === 'dark') {
        const on = surface === 'dark' ? 'dark' : 'light';

        images = (
            <img src={logoFile(type, on)} alt={appName} className={imgClass} />
        );
    } else {
        // Render both files and let the `.dark` class pick one, so the
        // logo never flashes the wrong colour on first paint.
        const lightPage = surface === 'auto' ? 'light' : 'dark';
        const darkPage = surface === 'auto' ? 'dark' : 'light';

        images = (
            <>
                <img
                    src={logoFile(type, lightPage)}
                    alt={appName}
                    className={cn(imgClass, 'dark:hidden')}
                />
                <img
                    src={logoFile(type, darkPage)}
                    alt=""
                    aria-hidden="true"
                    className={cn(imgClass, 'hidden dark:block')}
                />
            </>
        );
    }

    return (
        <Link
            className={cn('flex shrink-0 select-none', className)}
            href={href}
            {...props}
        >
            {images}
        </Link>
    );
}

export { Logo };
