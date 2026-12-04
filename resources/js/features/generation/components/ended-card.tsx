import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import app from '@/routes/app';
import type { FailureReason, Generation } from '../types';

const failureMessage: Record<FailureReason, string> = {
    validation_failed:
        'AI sudah mencoba tiga kali, tapi soalnya belum lolos validasi. Coba generate ulang, mungkin dengan deskripsi yang lebih spesifik.',
    agent_stopped: 'AI berhenti sebelum soalnya selesai. Coba generate ulang.',
    runner_unavailable:
        'Sandbox untuk menguji soal sedang tidak bisa dihubungi. Coba lagi beberapa menit lagi.',
    error: 'Ada gangguan saat membuat soal. Coba generate ulang.',
    declined: 'AI membatalkan pembuatan soal ini.',
};

/** Failed, expired or cancelled: say why, offer to try again. */
export function EndedCard({ generation }: { generation: Generation }) {
    const [processing, setProcessing] = useState(false);
    // The same request would be declined again, so there is no retry here.
    const declined =
        generation.status === 'failed' &&
        generation.failureReason === 'declined';

    const message =
        generation.status === 'failed'
            ? failureMessage[generation.failureReason ?? 'error']
            : generation.status === 'expired'
              ? 'Pertanyaan dari AI tidak dijawab dalam 30 menit. Generate ulang kalau masih mau soal ini.'
              : 'Generate ini sudah kamu batalkan.';

    return (
        <Card className="gap-4 max-md:p-4">
            <p className="text-sm">{message}</p>
            {declined && generation.declineReason && (
                <p className="text-sm">
                    <span className="font-medium">Alasannya:</span>{' '}
                    {generation.declineReason}
                </p>
            )}
            {generation.description && (
                <p className="rounded-lg bg-surface-warm p-4 text-sm text-muted-foreground">
                    “{generation.description}”
                </p>
            )}
            <div className="flex flex-wrap justify-end gap-3 max-md:flex-col-reverse">
                <Button variant="outline" asChild>
                    <Link href={app.dashboard.url()}>Kembali ke dashboard</Link>
                </Button>
                {!declined && (
                    <Button
                        disabled={processing}
                        onClick={() =>
                            router.post(
                                app.generations.retry.url(generation.id),
                                {},
                                {
                                    onStart: () => setProcessing(true),
                                    onFinish: () => setProcessing(false),
                                },
                            )
                        }
                    >
                        {processing && <Spinner />}
                        Generate ulang
                    </Button>
                )}
            </div>
        </Card>
    );
}
