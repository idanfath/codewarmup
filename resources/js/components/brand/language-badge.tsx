import { ChevronDown } from 'lucide-react';

import { LanguageIcon } from '@/components/brand/language-icon';
import { languageList, languages } from '@/components/brand/languages';
import type { LanguageId } from '@/components/brand/languages';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

/**
 * The language a new problem is solved in, as a pill next to the other
 * generate options. The default comes from the user's settings.
 */
export function LanguageBadge({
    value,
    onChange,
    className,
}: {
    value: LanguageId;
    onChange: (language: LanguageId) => void;
    className?: string;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={`Bahasa soal: ${languages[value].label}`}
                title="Soal dikerjakan dalam bahasa ini. Klik untuk ganti."
                className={cn(
                    'inline-flex items-center gap-1.5 rounded-full border border-primary/40 bg-primary/10 py-1 pr-2.5 pl-2 text-xs font-medium text-ember-text transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
                    className,
                )}
            >
                <LanguageIcon language={value} size="sm" className="size-4" />
                {languages[value].label}
                <ChevronDown aria-hidden="true" className="size-3.5" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="min-w-44">
                <DropdownMenuLabel className="text-xs font-normal text-muted-foreground">
                    Bahasa soal
                </DropdownMenuLabel>
                <DropdownMenuRadioGroup
                    value={value}
                    onValueChange={(next) => onChange(next as LanguageId)}
                >
                    {languageList.map((language) => (
                        <DropdownMenuRadioItem
                            key={language.id}
                            value={language.id}
                        >
                            <LanguageIcon language={language.id} size="sm" />
                            {language.label}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
