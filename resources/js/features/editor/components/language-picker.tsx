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
import { cn } from '@/lib/utils';

export function LanguagePicker({
    value,
    onChange,
    className,
}: {
    value: LanguageId;
    onChange: (language: LanguageId) => void;
    className?: string;
}) {
    return (
        <Select
            value={value}
            onValueChange={(next) => onChange(next as LanguageId)}
        >
            <SelectTrigger
                className={cn('w-40', className)}
                aria-label="Bahasa pemrograman"
            >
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
