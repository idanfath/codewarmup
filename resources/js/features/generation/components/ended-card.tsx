import { Link, router } from '@inertiajs/react';
import { FileText, Image } from 'lucide-react';
import { useState } from 'react';

import { LanguageBadge } from '@/components/brand/language-badge';
import { WebSearchBadge } from '@/components/brand/web-search-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import app from '@/routes/app';
import type { FailureReason, Generation } from '../types';

/** Same cap as a new generation's description. */
const MAX_DESCRIPTION = 500;

const failureMessage: Record<FailureReason, string> = {
    validation_failed:
        'AI sudah mencoba tiga kali, tapi soalnya belum lolos validasi. Coba buat ulang, mungkin dengan deskripsi yang lebih spesifik.',
    agent_stopped: 'AI berhenti sebelum soalnya selesai. Coba buat ulang.',
    runner_unavailable:
        'Sandbox untuk menguji soal sedang tidak bisa dihubungi. Coba lagi beberapa menit lagi.',
    error: 'Ada gangguan saat membuat soal. Coba buat ulang.',
    declined:
        'AI membatalkan pembuatan soal ini. Jatah generate-mu tidak terpakai.',
};

/**
 * Failed, expired or cancelled: say why, and offer "Buat ulang" with the
 * request editable. The materials stay attached.
 */
export function EndedCard({ generation }: { generation: Generation }) {
    const [description, setDescription] = useState(generation.description);
    const [webSearch, setWebSearch] = useState(generation.webSearch);
    const [language, setLanguage] = useState(generation.language);
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const declined =
        generation.status === 'failed' &&
        generation.failureReason === 'declined';
    const canSubmit =
        !processing &&
        (description.trim() !== '' || generation.materials.length > 0);

    const message =
        generation.status === 'failed'
            ? failureMessage[generation.failureReason ?? 'error']
            : generation.status === 'expired'
              ? 'Pertanyaan dari AI tidak dijawab dalam 30 menit. Buat ulang kalau masih mau soal ini.'
              : 'Generate ini sudah kamu batalkan.';

    const submit = () =>
        router.post(
            app.generations.retry.url(generation.id),
            {
                description: description.trim(),
                web_search: webSearch,
                language,
            },
            {
                onStart: () => {
                    setProcessing(true);
                    setError(null);
                },
                onError: (errors) =>
                    setError(
                        errors.description ??
                            Object.values(errors)[0] ??
                            'Gagal memulai generate.',
                    ),
                onFinish: () => setProcessing(false),
            },
        );

    return (
        <Card className="gap-4 max-md:p-4">
            <p className="text-sm">{message}</p>
            {declined && generation.declineReason && (
                <p className="text-sm">
                    <span className="font-medium">Alasannya:</span>{' '}
                    {generation.declineReason}
                </p>
            )}

            <div className="flex flex-col gap-2">
                <label
                    htmlFor="retry-description"
                    className="text-sm font-medium"
                >
                    {declined
                        ? 'Ubah permintaanmu, lalu buat ulang'
                        : 'Permintaanmu (bisa diubah)'}
                </label>
                <textarea
                    id="retry-description"
                    value={description}
                    maxLength={MAX_DESCRIPTION}
                    rows={3}
                    onChange={(event) => setDescription(event.target.value)}
                    placeholder="Mau latihan apa?"
                    className="field-sizing-content min-h-20 resize-none rounded-lg border bg-background px-3 py-2 text-sm transition-colors outline-none placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-3 focus-visible:ring-primary/20"
                />
                <p className="self-end font-mono text-xs text-muted-foreground">
                    {description.length}/{MAX_DESCRIPTION}
                </p>
            </div>

            {generation.materials.length > 0 && (
                <div className="flex flex-col gap-2">
                    <p className="text-xs text-muted-foreground">
                        Materi tetap dipakai:
                    </p>
                    <ul className="flex flex-wrap gap-2">
                        {generation.materials.map((material) => {
                            const Icon =
                                material.kind === 'pdf' ? FileText : Image;

                            return (
                                <li
                                    key={material.name}
                                    className="inline-flex min-w-0 items-center gap-1.5 rounded-full bg-surface-warm px-3 py-1 text-xs"
                                >
                                    <Icon
                                        className="size-3.5 shrink-0 text-ember-text"
                                        aria-hidden="true"
                                    />
                                    <span className="truncate">
                                        {material.name}
                                    </span>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            )}

            {error && (
                <p className="text-sm text-destructive" role="alert">
                    {error}
                </p>
            )}

            <div className="flex flex-wrap items-center gap-3 md:justify-end">
                <div className="flex flex-wrap items-center gap-2 max-md:w-full md:mr-auto">
                    <LanguageBadge value={language} onChange={setLanguage} />
                    <WebSearchBadge on={webSearch} onChange={setWebSearch} />
                </div>
                <Button variant="outline" asChild className="max-md:flex-1">
                    <Link href={app.dashboard.url()}>Ke dashboard</Link>
                </Button>
                <Button
                    disabled={!canSubmit}
                    onClick={submit}
                    className="max-md:flex-1"
                >
                    {processing && <Spinner />}
                    Buat ulang
                </Button>
            </div>
        </Card>
    );
}
