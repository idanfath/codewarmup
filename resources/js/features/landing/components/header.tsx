import { Link, usePage } from '@inertiajs/react';
import { EllipsisVertical } from 'lucide-react';

import { BrandFlame } from '@/components/brand/brand-flame';
import { Logo } from '@/components/brand/logo';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { login, register } from '@/routes';
import app from '@/routes/app';
import type { Auth } from '@/types/auth';

import { sections } from '../config';

const navLinks = [
    { label: 'Cara kerja', href: `#${sections.howItWorks}` },
    { label: 'Fitur', href: `#${sections.features}` },
    { label: 'FAQ', href: `#${sections.faq}` },
];

export function Header() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const signedIn = Boolean(auth?.user);

    return (
        <header className="sticky top-0 z-40 border-b bg-card/90 backdrop-blur supports-backdrop-filter:bg-card/75">
            <div className="mx-auto flex h-16 max-w-7xl items-center gap-4 px-5 lg:px-12">
                <Logo className="shrink-0" imageClassName="h-7 lg:h-8" />
                <span className="hidden items-center gap-2 rounded-full bg-accent px-3 py-1 font-mono text-xs tracking-wider text-ember-text uppercase lg:inline-flex">
                    <BrandFlame tone="mono" className="size-3.5" />
                    Warm up your logic
                </span>

                <nav
                    aria-label="Bagian halaman"
                    className="ml-auto hidden md:block"
                >
                    <ul className="flex items-center gap-8 text-sm">
                        {navLinks.map((link) => (
                            <li key={link.href}>
                                <a
                                    href={link.href}
                                    className="text-muted-foreground transition-colors hover:text-foreground"
                                >
                                    {link.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="ml-auto flex items-center gap-2 md:ml-8">
                    {signedIn ? (
                        <Button asChild>
                            <Link href={app.dashboard.url()}>
                                Buka dashboard
                            </Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild variant="outline">
                                <Link href={login.url()}>Masuk</Link>
                            </Button>
                            <Button asChild className="hidden md:inline-flex">
                                <Link href={register.url()}>Mulai</Link>
                            </Button>
                        </>
                    )}

                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="md:hidden"
                                aria-label="Menu"
                            >
                                <EllipsisVertical aria-hidden="true" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-48">
                            {navLinks.map((link) => (
                                <DropdownMenuItem key={link.href} asChild>
                                    <a href={link.href}>{link.label}</a>
                                </DropdownMenuItem>
                            ))}
                            {!signedIn && (
                                <DropdownMenuItem asChild>
                                    <Link href={register.url()}>Daftar</Link>
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>
    );
}
