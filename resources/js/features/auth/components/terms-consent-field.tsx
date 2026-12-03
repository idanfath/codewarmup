import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldError } from '@/components/ui/field';
import legal from '@/routes/legal';

interface TermsConsentFieldProps {
    id?: string;
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    error?: string;
    disabled?: boolean;
    className?: string;
}

export function TermsConsentField({
    id = 'terms',
    checked,
    onCheckedChange,
    error,
    disabled = false,
    className,
}: TermsConsentFieldProps) {
    return (
        <Field
            className={className}
            data-invalid={!!error}
            data-disabled={disabled || undefined}
        >
            <div className="flex items-start gap-3">
                <Checkbox
                    id={id}
                    checked={checked}
                    onCheckedChange={(state) => onCheckedChange(state === true)}
                    disabled={disabled}
                    aria-invalid={!!error}
                    className="mt-0.5"
                />
                <div className="flex-1 text-sm leading-relaxed text-muted-foreground">
                    <label htmlFor={id} className="cursor-pointer select-none">
                        Saya setuju dengan{' '}
                    </label>
                    <a
                        href={legal.terms().url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="font-medium text-ember-text underline underline-offset-4"
                    >
                        Syarat &amp; Ketentuan
                    </a>{' '}
                    <span>dan</span>{' '}
                    <a
                        href={legal.privacy().url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="font-medium text-ember-text underline underline-offset-4"
                    >
                        Kebijakan Privasi
                    </a>
                    <span>.</span>
                </div>
            </div>
            <FieldError>{error}</FieldError>
        </Field>
    );
}
