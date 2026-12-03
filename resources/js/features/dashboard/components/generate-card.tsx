import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import toast from 'react-hot-toast';

import { FileCard } from '@/components/brand/file-card';
import { PromptBox } from '@/components/brand/prompt-box';
import { UploadZone } from '@/components/brand/upload-zone';
import { Button } from '@/components/ui/button';
import { Card, CardTitle } from '@/components/ui/card';

import { formatFileSize } from '../lib/format';

const ACCEPT = '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png';
const ACCEPTED_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

type Material = { key: string; file: File };

export function GenerateCard() {
  const [prompt, setPrompt] = useState('');
  const [materials, setMaterials] = useState<Material[]>([]);
  const pickerRef = useRef<HTMLInputElement>(null);

  const addFiles = (files: File[]) => {
    const accepted = files.filter((file) => ACCEPTED_TYPES.includes(file.type));

    if (accepted.length < files.length) {
      toast.error('Hanya PDF, JPG, atau PNG yang bisa diunggah.');
    }

    setMaterials((current) => [
      ...current,
      ...accepted.map((file) => ({
        key: `${file.name}-${file.size}-${crypto.randomUUID()}`,
        file,
      })),
    ]);
  };

  const removeFile = (key: string) =>
    setMaterials((current) => current.filter((item) => item.key !== key));

  const canSubmit = prompt.trim().length > 0 || materials.length > 0;

  return (
    <Card className="gap-4 max-md:gap-3 max-md:p-4">
      <CardTitle className="max-md:text-base">Generate soal baru</CardTitle>
      <PromptBox
        value={prompt}
        onChange={setPrompt}
        placeholder="Mau latihan apa hari ini?"
        maxLength={500}
        onMicClick={() => toast('Input suara segera hadir.')}
      />
      <UploadZone
        className="max-md:hidden"
        title="Tarik modul atau foto materi ke sini"
        hint="PDF, JPG, atau PNG"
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
                kind={file.type === 'application/pdf' ? 'pdf' : 'image'}
                onRemove={() => removeFile(key)}
              />
            </li>
          ))}
        </ul>
      )}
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
          onClick={() => toast('Generate soal segera hadir.')}
        >
          Generate soal
        </Button>
      </div>
    </Card>
  );
}
