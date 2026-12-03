import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, LogOut, RotateCw } from 'lucide-react';
import type { ReactNode } from 'react';

import { CampfireArt } from '@/components/brand/campfire-art';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/hooks/use-confirm';
import StatusLayout from '@/layout/StatusLayout';
import { home, logout } from '@/routes';
import app from '@/routes/app';
import type { Auth } from '@/types/auth';

type ErrorStatus = 403 | 404 | 419 | 500 | 503;

type ErrorPageProps = {
    status: number;
    /** Only set when the server wrote it for users (see AppServiceProvider). */
    message?: string | null;
};

const copy: Record<ErrorStatus, { title: string; description: string }> = {
    403: {
        title: 'Kamu tidak punya akses ke sini',
        description:
            'Halaman ini bukan untuk akunmu. Kalau menurutmu ini keliru, hubungi kami.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description:
            'Tautannya mungkin salah ketik, atau halamannya sudah dihapus.',
    },
    419: {
        title: 'Sesimu sudah kedaluwarsa',
        description:
            'Halaman ini terbuka terlalu lama. Muat ulang, lalu coba lagi.',
    },
    500: {
        title: 'Ada yang rusak di server',
        description:
            'Bukan salahmu. Coba lagi sebentar lagi; kalau masih gagal, kabari kami.',
    },
    503: {
        title: 'Sedang dalam perawatan',
        description:
            'CodeWarmup akan kembali sebentar lagi. Coba muat ulang nanti.',
    },
};

function toErrorStatus(status: number): ErrorStatus {
    return status in copy ? (status as ErrorStatus) : 500;
}

const ErrorPage: InertiaPageWithLayout<ErrorPageProps> = ({
    status,
    message,
}) => {
    const [confirm, confirmDialog] = useConfirm();
    const { auth } = usePage<{ auth?: Auth }>().props;
    const user = auth?.user;
    const isBanned = Boolean(user?.is_banned);
    const known = toErrorStatus(status);
    const { title, description } = copy[known];
    const canRetry = known === 419 || known === 500 || known === 503;

    const confirmLogout = () =>
        confirm({
            title: 'Keluar dari akun?',
            description: 'Kamu perlu masuk lagi untuk melanjutkan.',
            confirmLabel: 'Keluar',
            cancelLabel: 'Batal',
            destructive: true,
            onConfirm: () => router.post(logout.url()),
        });

    return (
        <>
            <Head title={title} />

            <div className="flex flex-1 flex-col gap-8 sm:flex-none">
                <div className="dark relative overflow-hidden rounded-2xl bg-ink px-6 pt-6 pb-4 dark:border dark:bg-card">
                    <div
                        aria-hidden="true"
                        className="absolute inset-0 dot-grid [--dot-alpha:8%]"
                    />
                    <p className="relative font-mono text-6xl font-semibold tracking-tight text-ember">
                        {status}
                    </p>
                    <CampfireArt className="relative -mt-6 ml-auto w-44" />
                </div>

                <div className="flex flex-col gap-3">
                    <h1 className="font-heading text-3xl font-bold tracking-tight text-balance">
                        {title}
                    </h1>
                    <p className="text-muted-foreground">
                        {message || description}
                    </p>
                </div>

                <div className="mt-auto flex flex-col gap-2 sm:mt-0 sm:flex-row">
                    {isBanned ? (
                        <Button
                            size="lg"
                            mobileLarge
                            variant="destructive"
                            onClick={confirmLogout}
                        >
                            <LogOut aria-hidden="true" />
                            Keluar
                        </Button>
                    ) : (
                        <>
                            {canRetry ? (
                                <Button
                                    size="lg"
                                    mobileLarge
                                    onClick={() => window.location.reload()}
                                >
                                    <RotateCw aria-hidden="true" />
                                    Muat ulang
                                </Button>
                            ) : (
                                <Button asChild size="lg" mobileLarge>
                                    <Link
                                        href={
                                            user
                                                ? app.dashboard.url()
                                                : home.url()
                                        }
                                    >
                                        {user ? 'Ke dashboard' : 'Ke beranda'}
                                    </Link>
                                </Button>
                            )}
                            <Button
                                size="lg"
                                mobileLarge
                                variant="outline"
                                onClick={() => window.history.back()}
                            >
                                <ArrowLeft aria-hidden="true" />
                                Kembali
                            </Button>
                            {known === 403 && user && (
                                <Button
                                    size="lg"
                                    mobileLarge
                                    variant="ghost"
                                    onClick={confirmLogout}
                                >
                                    Ganti akun
                                </Button>
                            )}
                        </>
                    )}
                </div>
            </div>

            {confirmDialog}
        </>
    );
};

ErrorPage.layout = (page: ReactNode) => <StatusLayout>{page}</StatusLayout>;

export default ErrorPage;
