import cIcon from '@/components/brand/icons/c.svg';
import cppIcon from '@/components/brand/icons/cpp.svg';
import goIcon from '@/components/brand/icons/go.svg';
import javaIcon from '@/components/brand/icons/java.svg';
import javascriptIcon from '@/components/brand/icons/javascript.svg';
import pythonIcon from '@/components/brand/icons/python.svg';
import type { LanguageId } from '@/components/brand/languages';
import { languages } from '@/components/brand/languages';
import { cn } from '@/lib/utils';

type LanguageIconProps = {
    language: LanguageId;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
};

const sizeClass = {
    sm: 'size-5',
    md: 'size-7',
    lg: 'size-10',
};

/** Official logo marks from Devicon v2.18.0 (MIT, see icons/LICENSE-devicon). */
const iconUrls: Record<LanguageId, string> = {
    python: pythonIcon,
    cpp: cppIcon,
    java: javaIcon,
    javascript: javascriptIcon,
    c: cIcon,
    go: goIcon,
};

function LanguageIcon({ language, size = 'md', className }: LanguageIconProps) {
    return (
        <img
            src={iconUrls[language]}
            alt={languages[language].label}
            draggable={false}
            className={cn(
                'inline-block shrink-0 object-contain select-none',
                sizeClass[size],
                className,
            )}
        />
    );
}

export { LanguageIcon };
