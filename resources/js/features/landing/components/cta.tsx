import { Link, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { register } from '@/routes';
import app from '@/routes/app';
import type { Auth } from '@/types/auth';

export function Cta() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const href = auth?.user ? app.dashboard.url() : register.url();

    return (
        <section className="dark relative overflow-hidden bg-ink text-foreground dark:border-y dark:bg-card">
            <div
                aria-hidden="true"
                className="absolute inset-0 dot-grid [--dot-alpha:8%]"
            />
            <div className="relative mx-auto flex max-w-7xl flex-col gap-6 px-5 py-14 sm:flex-row sm:items-center sm:justify-between lg:px-12 lg:py-20">
                <h2 className="font-heading text-3xl font-bold tracking-tight lg:text-[2.75rem]">
                    Siap pemanasan 10 menit?
                </h2>
                <Button asChild size="lg" className="w-full sm:w-auto">
                    <Link href={href}>Generate soal pertama</Link>
                </Button>
            </div>
        </section>
    );
}
