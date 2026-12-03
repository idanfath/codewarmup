import type { SVGProps } from 'react';

import { cn } from '@/lib/utils';

type BrandFlameProps = SVGProps<SVGSVGElement> & {
    /** `color`: ember body with amber core. `mono`: one colour, `currentColor`. */
    tone?: 'color' | 'mono';
};

/**
 * The flame from the CodeWarmup mark, for streaks and other warm-up moments.
 * Size it with `size-*` classes. For plain UI icons use Lucide instead.
 */
function BrandFlame({ tone = 'color', className, ...props }: BrandFlameProps) {
    return (
        <svg
            viewBox="26 16 68 86"
            aria-hidden="true"
            className={cn('size-4 shrink-0', className)}
            {...props}
        >
            <path
                d="M62 18 C66 34 88 46 90 70 C92 88 78 100 60 100 C42 100 28 88 30 70 C31 58 38 50 44 44 C44 54 50 58 54 56 C50 42 54 28 62 18 Z"
                className={tone === 'color' ? 'fill-ember' : 'fill-current'}
            />
            {tone === 'color' && (
                <path
                    d="M60 60 C63 70 74 74 74 85 C74 93 68 97 60 97 C52 97 46 93 46 85 C46 76 56 72 60 60 Z"
                    className="fill-flame-amber"
                />
            )}
        </svg>
    );
}

export { BrandFlame };
