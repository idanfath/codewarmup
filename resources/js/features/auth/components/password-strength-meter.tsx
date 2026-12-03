import { cn } from '@/lib/utils';

import { passwordStrength } from '../lib/password-strength';

const labels = ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];

export function PasswordStrengthMeter({
    value,
    min,
}: {
    value: string;
    min: number;
}) {
    const score = passwordStrength(value, min);

    return (
        <div className="flex items-center gap-3">
            <div className="grid flex-1 grid-cols-4 gap-1" aria-hidden="true">
                {[1, 2, 3, 4].map((step) => (
                    <span
                        key={step}
                        className={cn(
                            'h-1 rounded-full bg-border transition-colors',
                            step <= score && score <= 1 && 'bg-destructive',
                            step <= score && score === 2 && 'bg-ember-text',
                            step <= score && score >= 3 && 'bg-success',
                        )}
                    />
                ))}
            </div>
            <span
                className="w-20 text-right text-xs text-muted-foreground"
                aria-live="polite"
            >
                {labels[score]}
            </span>
        </div>
    );
}
