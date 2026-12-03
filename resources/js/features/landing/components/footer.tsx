import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, LogOut, Mail } from 'lucide-react';
import * as React from 'react';

import { Logo } from '@/components/brand/logo';
import { Container } from '@/components/layout/container';
import { cn, sentenceCase } from '@/lib/utils';
import { login, logout, register } from '@/routes';
import app from '@/routes/app';
import type { FooterColumn, FooterProps } from '../types';



const appName = import.meta.env.VITE_APP_NAME;

const defaultColumns: FooterColumn[] = [
  {
    title: 'Aplikasi',
    links: [
      { label: 'Beranda', href: '/' },
      { label: 'Tentang', href: '#about' },
    ],
  },
  {
    title: 'Bantuan',
    links: [
      { label: 'Pertanyaan umum', href: '#faq' },
    ],
  },
];

function Footer({
  description = 'Platform aplikasi modern berbasis web yang cepat, aman, dan mudah digunakan.',
  columns = defaultColumns,
  className,
}: FooterProps) {
  const { auth } = usePage<any>().props;
  const user = auth?.user;

  return (
    <footer className={cn('bg-foreground text-background', className)}>
      <Container className="py-14 sm:py-18">
        <div className="grid gap-12 lg:grid-cols-[1.35fr_2fr] lg:gap-16">
          <div>
            <Logo surface="inverse" size="large" />
            <p className="mt-5 max-w-sm text-sm leading-7 text-white/60">
              {description}
            </p>
            <a
              href="mailto:zidanthings@gmail.com"
              className="mt-6 inline-flex items-center gap-2 rounded-lg text-sm font-bold text-white outline-none hover:text-primary focus-visible:ring-3 focus-visible:ring-primary/30"
            >
              <Mail className="size-4" aria-hidden="true" />
              zidanthings@gmail.com
            </a>
          </div>

          <nav
            aria-label="Navigasi footer"
            className="grid grid-cols-2 gap-8 sm:grid-cols-3"
          >
            {columns.map((column) => (
              <div key={column.title}>
                <h2 className="text-xs font-extrabold tracking-[0.12em] text-white/45 uppercase">
                  {column.title}
                </h2>
                <ul className="mt-5 space-y-3">
                  {column.links.map((item) => (
                    <li key={item.href + item.label}>
                      <a
                        className="text-sm font-semibold text-white/72 transition-colors hover:text-white"
                        href={item.href}
                      >
                        {item.label}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
          </nav>
        </div>

        <div className="mt-12 flex flex-col gap-6 border-t border-white/10 pt-7 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p className="text-xs font-bold text-white/70">
              {sentenceCase(appName, true)}
            </p>
            <p className="mt-1 text-xs text-white/38">
              &copy; {new Date().getFullYear()} {sentenceCase(appName, true)}. All rights reserved.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-4">
            {user ? (
              <>
                <Link
                  href={logout.url()}
                  method="post"
                  as="button"
                  className="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:text-white"
                >
                  Keluar{' '}
                  <LogOut
                    className="size-3.5"
                    aria-hidden="true"
                  />
                </Link>
                <Link
                  href={app.dashboard.url()}
                  className="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:text-white"
                >
                  Buka Aplikasi{' '}
                  <ArrowUpRight
                    className="size-3.5"
                    aria-hidden="true"
                  />
                </Link>
              </>
            ) : (
              <>
                <Link
                  href={login.url()}
                  className="text-xs font-bold text-white/60 hover:text-white"
                >
                  Masuk
                </Link>
                <Link
                  href={register.url()}
                  className="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:text-white"
                >
                  Buat akun{' '}
                  <ArrowUpRight
                    className="size-3.5"
                    aria-hidden="true"
                  />
                </Link>
              </>
            )}
          </div>
        </div>
      </Container>
    </footer>
  );
}

export { Footer };
