import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';

import { GoogleIcon } from '@/components/brand/google-icon';
import { Button } from '@/components/ui/button';

export function AuthDivider() {
    return (
        <div className="flex items-center gap-3 text-sm text-muted-foreground">
            <span className="h-px flex-1 bg-border" />
            atau
            <span className="h-px flex-1 bg-border" />
        </div>
    );
}

export function GoogleButton({
    children,
    ...props
}: ComponentProps<typeof Button>) {
    return (
        <Button type="button" variant="outline" className="w-full" {...props}>
            <GoogleIcon />
            {children}
        </Button>
    );
}

/** "Belum punya akun? Daftar" line under the form. */
export function AuthSwitch({
    prompt,
    href,
    children,
}: {
    prompt: string;
    href: string;
    children: ReactNode;
}) {
    return (
        <p className="text-sm text-muted-foreground">
            {prompt}{' '}
            <Link
                href={href}
                className="font-semibold text-ember-text underline-offset-4 hover:underline"
            >
                {children}
            </Link>
        </p>
    );
}

export const authLinkClass =
    'text-sm font-semibold text-ember-text underline-offset-4 hover:underline';
