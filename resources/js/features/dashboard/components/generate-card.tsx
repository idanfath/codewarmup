import { Link, router, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import toast from 'react-hot-toast';

import { FileCard } from '@/components/brand/file-card';
import { PromptBox } from '@/components/brand/prompt-box';
import { UploadZone } from '@/components/brand/upload-zone';
import { Button } from '@/components/ui/button';
import { Card, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import app from '@/routes/app';
import { useVoiceRecorder } from '../hooks/use-voice-recorder';
import { formatFileSize } from '../lib/format';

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
const MAX_FILE_BYTES = 20 * 1024 * 1024;

type Material = { key: string; file: File };

type GenerateCardProps = {
    activeGeneration: { url: string } | null;
    runningAttemptUrl: string | null;
};

export function GenerateCard({
    activeGeneration,
    runningAttemptUrl,
}: GenerateCardProps) {
    const [prompt, setPrompt] = useState('');
    const [materials, setMaterials] = useState<Material[]>([]);
    const [processing, setProcessing] = useState(false);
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

    const addFiles = (files: File[]) => {
        // Some browsers report HEIC photos with no type, so the extension counts too.
        const typed = files.filter(
            (file) =>
                ACCEPTED_TYPES.includes(file.type) ||
                /\.(heic|heif)$/i.test(file.name),
        );
        const accepted = typed.filter((file) => file.size <= MAX_FILE_BYTES);

        if (typed.length < files.length) {
            toast.error('Materi harus PDF atau foto (JPG, PNG, WebP, HEIC).');
        } else if (accepted.length < typed.length) {
            toast.error('Ukuran tiap file maksimal 20 MB.');
        }

        const room = MAX_FILES - materials.length;

        if (accepted.length > room) {
            toast.error(`Maksimal ${MAX_FILES} file materi.`);
        }

        setMaterials((current) => [
            ...current,
            ...accepted.slice(0, Math.max(0, room)).map((file) => ({
                key: `${file.name}-${file.size}-${crypto.randomUUID()}`,
                file,
            })),
        ]);
    };

    const removeFile = (key: string) =>
        setMaterials((current) => current.filter((item) => item.key !== key));

    const blocked = Boolean(activeGeneration || runningAttemptUrl);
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
                onFiles={addFiles}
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
                    addFiles(Array.from(event.target.files ?? []));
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
                                kind={
                                    file.type === 'application/pdf'
                                        ? 'pdf'
                                        : 'image'
                                }
                                onRemove={() => removeFile(key)}
                            />
                        </li>
                    ))}
                </ul>
            )}
            {activeGeneration ? (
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
            ) : null}
            <div className="flex items-center gap-3 md:justify-end">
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
        </Card>
    );
}
