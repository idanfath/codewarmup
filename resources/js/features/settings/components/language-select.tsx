import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import toast from 'react-hot-toast';

import { LanguageIcon } from '@/components/brand/language-icon';
import { languageList } from '@/components/brand/languages';
import type { LanguageId } from '@/components/brand/languages';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import preferences from '@/routes/app/preferences';

/** Saves the default language (new problems, free editor) as soon as it changes. */
export function LanguageSelect({ id }: { id: string }) {
  const saved = usePage<{ default_language?: LanguageId }>().props.default_language ?? 'python';
  const [pending, setPending] = useState<{ base: LanguageId; value: LanguageId } | null>(null);
  const value = pending && pending.base === saved ? pending.value : saved;

  const change = (next: string) => {
    const language = next as LanguageId;

    setPending({ base: saved, value: language });
    router.patch(
      preferences.update().url,
      { default_language: language },
      {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => toast.success('Bahasa default disimpan.'),
      },
    );
  };

  return (
    <Select value={value} onValueChange={change}>
      <SelectTrigger id={id} className="w-full" aria-label="Bahasa default">
        <SelectValue />
      </SelectTrigger>
      <SelectContent position="popper">
        {languageList.map((language) => (
          <SelectItem key={language.id} value={language.id}>
            <LanguageIcon language={language.id} size="sm" />
            {language.label}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  );
}
