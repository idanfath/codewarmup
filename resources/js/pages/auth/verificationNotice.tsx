import { router, usePage } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { useConfirm } from '@/hooks/use-confirm';
import AuthLayout from '@/layout/AuthLayout';
import { home, logout } from '@/routes';
import verification from '@/routes/verification';

const COOLDOWN_MS = 60_000;
const STORAGE_KEY = 'lastVerificationEmailSent';

const Notice = () => {
    const [confirm, confirmDialog] = useConfirm();
    const id = usePage().props.id as string;
    // Read after mount so the server and first client render match.
    const [lastSentTime, setLastSentTime] = useState<number | null>(null);

    useEffect(() => {
        try {
            const stored = Number(localStorage.getItem(STORAGE_KEY));

            if (stored && Date.now() - stored < COOLDOWN_MS) {
                // eslint-disable-next-line react-hooks/set-state-in-effect
                setLastSentTime(stored);
            }
        } catch {
            // storage blocked: no cooldown to restore
        }
    }, []);

    useEffect(() => {
        if (lastSentTime === null) {
            return;
        }

        const timer = window.setTimeout(
            () => setLastSentTime(null),
            Math.max(0, COOLDOWN_MS - (Date.now() - lastSentTime)),
        );

        return () => window.clearTimeout(timer);
    }, [lastSentTime]);

    const isCooldownActive = lastSentTime !== null;

    function handleResend() {
        router.post(verification.send.url(), { id });
        const now = Date.now();
        setLastSentTime(now);

        try {
            localStorage.setItem(STORAGE_KEY, now.toString());
        } catch {
            // storage blocked: the cooldown just won't survive a reload
        }
    }

    return (
        <div className="flex flex-col gap-5">
            <div className="flex items-start gap-3 rounded-lg bg-surface-warm p-4">
                <span className="grid size-10 shrink-0 place-items-center rounded-md bg-accent text-ember-text">
                    <MailCheck className="size-5" aria-hidden="true" />
                </span>
                <p className="text-sm text-muted-foreground">
                    Buka email dari CodeWarmup dan klik link verifikasinya.
                    Tidak ada? Cek folder spam, atau kirim ulang di bawah.
                </p>
            </div>

            <Button
                className="w-full"
                onClick={handleResend}
                disabled={isCooldownActive}
            >
                {isCooldownActive
                    ? 'Terkirim, tunggu sebentar'
                    : 'Kirim ulang email'}
            </Button>

            <div className="grid grid-cols-2 gap-3">
                <Button
                    variant="outline"
                    onClick={() => router.get(home.url())}
                >
                    Kembali
                </Button>
                <Button
                    variant="ghost"
                    onClick={() =>
                        confirm({
                            title: 'Keluar dari akun?',
                            description: 'Kamu bisa masuk lagi kapan saja.',
                            confirmLabel: 'Keluar',
                            cancelLabel: 'Batal',
                            destructive: true,
                            onConfirm: () => router.post(logout.url()),
                        })
                    }
                >
                    Keluar
                </Button>
            </div>
            {confirmDialog}
        </div>
    );
};

Notice.layout = (page: ReactNode) => (
    <AuthLayout
        title="Verifikasi email"
        heading="Cek email kamu"
        description="Satu langkah lagi: verifikasi emailmu supaya akunnya aktif."
    >
        {page}
    </AuthLayout>
);

export default Notice;
