import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { BrandFlame } from '@/components/brand/brand-flame';
import { Logo } from '@/components/brand/logo';
import { TestChip } from '@/components/brand/test-chip';

import Layout from './Layout';

export type AuthBrandCopy = {
    /** Big line on the brand panel. */
    title: string;
    /** Supporting line on desktop. */
    subtitle: string;
    /** One short line under the title on mobile. */
    short: string;
};

export const authBrand = {
    login: {
        title: 'Lima menit pemanasan, satu soal yang pas.',
        subtitle: 'Masuk untuk lanjut dari streak dan soal terakhirmu.',
        short: 'Lanjut dari streak dan soal terakhirmu',
    },
    register: {
        title: 'Soal dari materimu sendiri, dinilai sungguhan.',
        subtitle:
            'Buat akun gratis. Upload modul, jawab satu pertanyaan, langsung latihan.',
        short: 'Upload modul, langsung latihan',
    },
} satisfies Record<string, AuthBrandCopy>;

type AuthLayoutProps = {
    title?: string;
    heading: string;
    description?: ReactNode;
    brand?: AuthBrandCopy;
    children: ReactNode;
    footer?: ReactNode;
};

const sampleTests = [1, 2, 3, 4, 5, 6, 7, 8].map((index) => ({
    index,
    status: index === 4 ? ('failed' as const) : ('passed' as const),
}));

/** Sample "submit" card on the brand panel: what a warm-up looks like. */
function StreakSample() {
    return (
        <div
            aria-hidden="true"
            className="flex w-fit flex-col gap-3 rounded-lg border border-border bg-card/60 p-4"
        >
            <div className="flex flex-wrap gap-1.5">
                {sampleTests.map((test) => (
                    <TestChip key={test.index} {...test} />
                ))}
            </div>
            <p className="flex items-center gap-2 text-sm font-semibold text-foreground">
                <BrandFlame className="size-4" />5 hari beruntun
            </p>
        </div>
    );
}

/**
 * Split auth screen from the Figma "Masuk" / "Daftar" frames: an ink brand
 * panel (always dark, via a local `.dark` scope) and the form. On mobile the
 * panel shrinks to a band above the form.
 */
export default function AuthLayout({
    title,
    heading,
    description,
    brand = authBrand.login,
    children,
    footer,
}: AuthLayoutProps) {
    return (
        <Layout>
            {title && <Head title={title} />}
            <div className="min-h-dvh bg-background lg:grid lg:grid-cols-[43fr_57fr]">
                <aside className="dark relative overflow-hidden bg-ink text-foreground lg:sticky lg:top-0 lg:h-dvh dark:bg-card lg:dark:border-r lg:dark:border-border">
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 dot-grid opacity-70"
                    />
                    <div className="relative flex h-full flex-col gap-4 px-5 py-6 sm:px-8 lg:gap-0 lg:px-14 lg:py-14">
                        <Logo className="w-fit" imageClassName="h-8 lg:h-10" />
                        <div className="flex flex-col gap-3 lg:my-auto lg:gap-6">
                            <p className="max-w-xl font-heading text-2xl font-bold tracking-tight text-balance lg:text-[2.75rem] lg:leading-[1.2]">
                                {brand.title}
                            </p>
                            <p className="hidden max-w-md text-muted-foreground lg:block">
                                {brand.subtitle}
                            </p>
                            <p className="flex items-center gap-2 text-sm text-muted-foreground lg:hidden">
                                <BrandFlame className="size-4" />
                                {brand.short}
                            </p>
                            <div className="hidden lg:block">
                                <StreakSample />
                            </div>
                        </div>
                        <p className="hidden font-mono text-xs tracking-[0.2em] text-muted-foreground uppercase lg:block">
                            Warm up your logic
                        </p>
                    </div>
                </aside>

                <main className="flex justify-center px-5 py-8 sm:px-8 lg:items-center lg:px-10 lg:py-14">
                    <div className="flex w-full max-w-[400px] flex-col gap-6">
                        <header className="flex flex-col gap-1.5">
                            <h1 className="font-heading text-3xl font-bold tracking-tight lg:text-4xl">
                                {heading}
                            </h1>
                            {description && (
                                <p className="text-muted-foreground">
                                    {description}
                                </p>
                            )}
                        </header>
                        {children}
                        {footer}
                    </div>
                </main>
            </div>
        </Layout>
    );
}
