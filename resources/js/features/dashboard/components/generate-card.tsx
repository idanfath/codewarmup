import { Link, router, usePage } from '@inertiajs/react';
import { Globe, Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import toast from 'react-hot-toast';

import { FileCard } from '@/components/brand/file-card';
import { PromptBox } from '@/components/brand/prompt-box';
import { UploadZone } from '@/components/brand/upload-zone';
import { Button } from '@/components/ui/button';
import { Card, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import app from '@/routes/app';
import { useVoiceRecorder } from '../hooks/use-voice-recorder';
import { formatFileSize } from '../lib/format';
import { shrinkPhoto } from '../lib/shrink-photo';

const ACCEPTED_TYPES = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/heic',
    'image/heif',
];
const ACCEPT = `.pdf,.jpg,.jpeg,.png,.webp,.heic,.heif,${ACCEPTED_TYPES.join(',')}`;
const MAX_PROMPT_LENGTH = 500;
const MAX_FILES = 5;
const MAX_PDF_BYTES = 10 * 1024 * 1024;
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;
const SIZE_MESSAGE =
    'File terlalu besar. PDF maksimal 10 MB, foto maksimal 5 MB.';

const isPdf = (file: File) =>
    file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

type Material = { key: string; file: File };

type GenerateCardProps = {
    activeGeneration: { url: string } | null;
    runningAttemptUrl: string | null;
    /** Null for admin accounts, which cannot generate. */
    quota: { left: number; limit: number } | null;
};

export function GenerateCard({
    activeGeneration,
    runningAttemptUrl,
    quota,
}: GenerateCardProps) {
    const [prompt, setPrompt] = useState('');
    const [materials, setMaterials] = useState<Material[]>([]);
    const [processing, setProcessing] = useState(false);
    const [webSearch, setWebSearch] = useState(true);
    const pickerRef = useRef<HTMLInputElement>(null);
    const { voiceInput } = usePage<{ voiceInput?: boolean }>().props;

    // A second take adds to what is already there instead of replacing it.
    const voice = useVoiceRecorder((text) => {
        const joined = prompt.trim() ? `${prompt.trimEnd()} ${text}` : text;

        if (joined.length > MAX_PROMPT_LENGTH) {
            toast('Deskripsi terlalu panjang, sebagian dipotong.');
        }

        setPrompt(joined.slice(0, MAX_PROMPT_LENGTH));
    });

    const addFiles = async (files: File[]) => {
        // Some browsers report HEIC photos with no type, so the extension counts too.
        const typed = files.filter(
            (file) =>
                ACCEPTED_TYPES.includes(file.type) ||
                /\.(heic|heif)$/i.test(file.name),
        );
        const prepared = await Promise.all(
            typed.map((file) => (isPdf(file) ? file : shrinkPhoto(file))),
        );
        const accepted = prepared.filter(
            (file) =>
                file.size <= (isPdf(file) ? MAX_PDF_BYTES : MAX_PHOTO_BYTES),
        );

        if (typed.length < files.length) {
            toast.error('Materi harus PDF atau foto (JPG, PNG, WebP, HEIC).');
        } else if (accepted.length < prepared.length) {
            toast.error(SIZE_MESSAGE);
        }

        // Counted against the list as it is now: shrinking took a moment.
        setMaterials((current) => {
            const room = Math.max(0, MAX_FILES - current.length);

            if (accepted.length > room) {
                // The id keeps a StrictMode double run from showing it twice.
                toast.error(`Maksimal ${MAX_FILES} file materi.`, {
                    id: 'max-files',
                });
            }

            return [
                ...current,
                ...accepted.slice(0, room).map((file) => ({
                    key: `${file.name}-${file.size}-${crypto.randomUUID()}`,
                    file,
                })),
            ];
        });
    };

    const removeFile = (key: string) =>
        setMaterials((current) => current.filter((item) => item.key !== key));

    const adminAccount = quota === null;
    const outOfQuota = quota?.left === 0;
    const blocked =
        Boolean(activeGeneration || runningAttemptUrl) ||
        adminAccount ||
        outOfQuota;
    const canSubmit =
        !blocked &&
        !processing &&
        (prompt.trim().length > 0 || materials.length > 0);

    const submit = () =>
        router.post(
            app.generations.store.url(),
            {
                description: prompt.trim(),
                materials: materials.map(({ file }) => file),
                web_search: webSearch,
            },
            {
                forceFormData: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ?? 'Gagal memulai generate.',
                    ),
            },
        );

    return (
        <Card className="gap-4 max-md:gap-3 max-md:p-4">
            <CardTitle className="max-md:text-base">
                Generate soal baru
            </CardTitle>
            <PromptBox
                value={prompt}
                onChange={setPrompt}
                placeholder="Mau latihan apa hari ini?"
                maxLength={MAX_PROMPT_LENGTH}
                showMic={Boolean(voiceInput)}
                micState={voice.state}
                recordingSeconds={voice.seconds}
                onMicClick={voice.start}
                onMicStop={voice.stop}
                onMicCancel={voice.cancel}
            />
            <UploadZone
                className="max-md:hidden"
                title="Tarik modul atau foto materi ke sini"
                hint="PDF atau foto, maksimal 5 file"
                accept={ACCEPT}
                onFiles={(files) => void addFiles(files)}
            />
            <input
                ref={pickerRef}
                type="file"
                multiple
                accept={ACCEPT}
                className="sr-only"
                tabIndex={-1}
                aria-hidden="true"
                onChange={(event) => {
                    void addFiles(Array.from(event.target.files ?? []));
                    event.target.value = '';
                }}
            />
            {materials.length > 0 && (
                <ul className="flex flex-wrap gap-3 max-md:flex-col max-md:gap-2">
                    {materials.map(({ key, file }) => (
                        <li key={key} className="min-w-0 max-md:w-full">
                            <FileCard
                                name={file.name}
                                size={formatFileSize(file.size)}
                                kind={isPdf(file) ? 'pdf' : 'image'}
                                onRemove={() => removeFile(key)}
                            />
                        </li>
                    ))}
                </ul>
            )}
            {adminAccount ? (
                <p className="text-sm text-muted-foreground">
                    Akun admin tidak bisa generate soal. Pakai akun user biasa.
                </p>
            ) : activeGeneration ? (
                <p className="text-sm text-muted-foreground">
                    Soalmu masih dibuat.{' '}
                    <Link
                        href={activeGeneration.url}
                        className="font-medium text-ember-text hover:underline"
                    >
                        Lihat progresnya
                    </Link>
                </p>
            ) : runningAttemptUrl ? (
                <p className="text-sm text-muted-foreground">
                    Selesaikan attempt yang sedang berjalan dulu.{' '}
                    <Link
                        href={runningAttemptUrl}
                        className="font-medium text-ember-text hover:underline"
                    >
                        Lanjutkan attempt
                    </Link>
                </p>
            ) : outOfQuota ? (
                <p className="text-sm text-muted-foreground">
                    Jatah generate hari ini sudah habis ({quota?.limit} soal).
                    Besok bisa generate lagi.
                </p>
            ) : null}
            <div className="flex flex-wrap items-center gap-3 md:justify-end">
                <div className="max-md:w-full md:mr-auto">
                    <button
                        type="button"
                        aria-pressed={webSearch}
                        title={
                            webSearch
                                ? 'AI boleh mencari di web. Klik untuk mematikan.'
                                : 'AI tidak mencari di web. Klik untuk menyalakan.'
                        }
                        onClick={() => setWebSearch((on) => !on)}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
                            webSearch
                                ? 'border-primary/40 bg-primary/10 text-ember-text'
                                : 'border-dashed border-border text-muted-foreground hover:text-foreground',
                        )}
                    >
                        <Globe aria-hidden="true" className="size-3.5" />
                        Cari di web
                    </button>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    className="border-dashed border-primary/40 bg-transparent md:hidden"
                    onClick={() => pickerRef.current?.click()}
                >
                    <Plus aria-hidden="true" />
                    Materi
                </Button>
                <Button
                    type="button"
                    className="max-md:flex-1"
                    disabled={!canSubmit}
                    onClick={submit}
                >
                    {processing && <Spinner />}
                    Generate soal
                </Button>
            </div>
            {quota && !outOfQuota && (
                <p className="-mt-2 text-right text-xs text-muted-foreground max-md:-mt-1">
                    Sisa {quota.left} dari {quota.limit} soal hari ini
                </p>
            )}
        </Card>
    );
}
