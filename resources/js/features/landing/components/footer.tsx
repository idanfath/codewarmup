import { Link } from '@inertiajs/react';

import { Logo } from '@/components/brand/logo';
import { login, register } from '@/routes';
import app from '@/routes/app';
import legal from '@/routes/legal';

import { contactHref, projectLinks, sections } from '../config';
import type { FooterColumn } from '../types';

const columns: FooterColumn[] = [
    {
        title: 'Produk',
        links: [
            { label: 'Cara kerja', href: `#${sections.howItWorks}` },
            { label: 'Fitur', href: `#${sections.features}` },
            { label: 'FAQ', href: `#${sections.faq}` },
            { label: 'Mulai pemanasan', href: register.url(), internal: true },
        ],
    },
    {
        title: 'Akun',
        links: [
            { label: 'Masuk', href: login.url(), internal: true },
            { label: 'Daftar', href: register.url(), internal: true },
            {
                label: 'Soal Saya',
                href: app.problems.index.url(),
                internal: true,
            },
        ],
    },
    {
        title: 'Proyek',
        links: [
            {
                label: 'Repositori GitHub',
                href: projectLinks.github,
                external: true,
            },
            {
                label: 'Proposal (PDF)',
                href: projectLinks.proposal,
                external: true,
            },
            { label: 'Video demo', href: projectLinks.video, external: true },
        ],
    },
];

const linkClass =
    'text-sm text-muted-foreground transition-colors hover:text-foreground';

function FooterLink({ link }: { link: FooterColumn['links'][number] }) {
    if (!link.href) {
        return (
            <span className="text-sm text-muted-foreground/70">
                {link.label}{' '}
                <span className="font-mono text-[0.6875rem] uppercase">
                    segera
                </span>
            </span>
        );
    }

    if (link.internal) {
        return (
            <Link href={link.href} className={linkClass}>
                {link.label}
            </Link>
        );
    }

    return (
        <a
            href={link.href}
            className={linkClass}
            {...(link.external ? { target: '_blank', rel: 'noreferrer' } : {})}
        >
            {link.label}
        </a>
    );
}

export function Footer() {
    return (
        <footer className="border-t bg-background">
            <div className="mx-auto max-w-7xl px-5 py-12 lg:px-12 lg:py-16">
                <div className="grid gap-10 lg:grid-cols-[1.2fr_2fr] lg:gap-16">
                    <div className="flex flex-col items-start gap-4">
                        <Logo imageClassName="h-8" />
                        <p className="max-w-xs text-sm text-muted-foreground">
                            Pemanasan coding dari materi kuliahmu sendiri. Soal
                            dibuat AI, nilai ditentukan runner.
                        </p>
                        <span className="rounded-full bg-ember/10 px-3 py-1 text-xs font-medium text-ember-text">
                            IT Competition 2026, Web Development
                        </span>
                    </div>

                    <nav
                        aria-label="Navigasi footer"
                        className="grid grid-cols-2 gap-8 sm:grid-cols-3"
                    >
                        {columns.map((column) => (
                            <div key={column.title}>
                                <h2 className="font-mono text-xs tracking-[0.14em] text-muted-foreground uppercase">
                                    {column.title}
                                </h2>
                                <ul className="mt-4 space-y-2.5">
                                    {column.links.map((link) => (
                                        <li key={link.label}>
                                            <FooterLink link={link} />
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </nav>
                </div>

                <div className="mt-12 flex flex-col gap-4 border-t pt-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <p>&copy; 2026 CodeWarmup</p>
                    <div className="flex gap-5">
                        <Link
                            href={legal.privacy.url()}
                            className="hover:text-foreground"
                        >
                            Privasi
                        </Link>
                        <Link
                            href={legal.terms.url()}
                            className="hover:text-foreground"
                        >
                            Ketentuan
                        </Link>
                        <a href={contactHref} className="hover:text-foreground">
                            Kontak
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    );
}
