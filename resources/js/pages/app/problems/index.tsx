import { Link } from '@inertiajs/react';
import { List } from 'lucide-react';
import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import AppLayout from '@/layout/AppLayout';
import app from '@/routes/app';

const ProblemsIndex: InertiaPageWithLayout = () => {
    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-col gap-1">
                <h1 className="font-heading text-2xl font-bold tracking-tight md:text-3xl">
                    Soal Saya
                </h1>
            </div>
            <div className="flex flex-col items-center justify-center gap-4 rounded-3xl border bg-card px-6 py-16 text-center">
                <span className="grid size-14 place-items-center rounded-md bg-accent text-ember-text">
                    <List className="size-6" aria-hidden="true" />
                </span>
                <div className="flex flex-col gap-1">
                    <h2 className="font-heading text-xl font-bold">
                        Belum ada soal
                    </h2>
                    <p className="max-w-sm text-sm text-muted-foreground">
                        Soal yang kamu buat atau kerjakan akan muncul di sini.
                    </p>
                </div>
                <Button asChild>
                    <Link href={app.dashboard()}>Kembali ke dashboard</Link>
                </Button>
            </div>
        </div>
    );
};

ProblemsIndex.layout = (page: ReactNode) => (
    <AppLayout title="Soal Saya">{page}</AppLayout>
);

export default ProblemsIndex;
