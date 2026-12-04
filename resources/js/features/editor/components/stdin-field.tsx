import { cn } from '@/lib/utils';

/** Free stdin for "Input sendiri"; ember outline while active (docs/brand.md). */
export function StdinField({
    value,
    onChange,
    className,
}: {
    value: string;
    onChange: (value: string) => void;
    className?: string;
}) {
    return (
        <label className={cn('flex min-w-0 flex-col gap-1.5', className)}>
            <span className="text-xs font-semibold text-muted-foreground">
                Input (stdin)
            </span>
            <textarea
                value={value}
                onChange={(event) => onChange(event.target.value)}
                rows={5}
                spellCheck={false}
                autoCapitalize="off"
                autoCorrect="off"
                placeholder="Tulis input untuk programmu di sini"
                className="min-h-28 w-full flex-1 resize-y rounded-md border bg-card px-3 py-2.5 font-mono text-[13px] leading-relaxed outline-none placeholder:font-sans placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-3 focus-visible:ring-primary/20"
            />
        </label>
    );
}
