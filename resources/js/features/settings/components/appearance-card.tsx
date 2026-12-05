import { useId } from 'react';

import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useAppearance } from '@/hooks/use-appearance';
import { useMediaQuery } from '@/hooks/use-media-query';

import { LanguageSelect } from './language-select';
import { ThemePicker, ThemeSegmented } from './theme-picker';

export function AppearanceCard() {
  const { theme, update } = useAppearance();
  const isDesktop = useMediaQuery('(min-width: 768px)');
  const languageId = useId();

  return (
    <Card className="gap-5 max-md:p-4">
      {isDesktop && (
        <CardHeader>
          <CardTitle>Tampilan</CardTitle>
          <CardDescription>
            Tema dan bahasa yang dipakai saat mengerjakan soal.
          </CardDescription>
        </CardHeader>
      )}
      <div className="flex flex-col gap-2">
        <span className="text-sm font-medium">Tema</span>
        {isDesktop ? (
          <ThemePicker value={theme} onChange={update} />
        ) : (
          <ThemeSegmented value={theme} onChange={update} />
        )}
      </div>
      <div className="flex flex-col gap-2">
        <Label htmlFor={languageId} className="font-medium">
          Bahasa default
        </Label>
        <LanguageSelect id={languageId} />
        <p className="text-xs text-muted-foreground">
          Terpilih otomatis saat membuat soal baru dan di editor bebas.
        </p>
      </div>
    </Card>
  );
}
