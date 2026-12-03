export type PasswordRules = {
    min: number;
    mixedCase: boolean;
    numbers: boolean;
    symbols: boolean;
};

export const defaultPasswordRules: PasswordRules = {
    min: 8,
    mixedCase: false,
    numbers: false,
    symbols: false,
};

/** 0 (empty) to 4 (strong). A rough guide for the meter, not a validator. */
export function passwordStrength(value: string, min: number): number {
    if (!value) {
        return 0;
    }

    let score = 1;

    if (value.length >= min) {
        score++;
    }

    if (/[a-z]/i.test(value) && /\d/.test(value)) {
        score++;
    }

    if (
        value.length >= min + 4 &&
        /[A-Z]/.test(value) &&
        /[a-z]/.test(value) &&
        /[^A-Za-z0-9]/.test(value)
    ) {
        score++;
    }

    return Math.min(score, 4);
}

/** The hint under the password field, matching the server's rules. */
export function passwordHint(rules: PasswordRules): string {
    const parts = ['huruf'];

    if (rules.mixedCase) {
        parts[0] = 'huruf besar dan kecil';
    }

    if (rules.numbers || !rules.symbols) {
        parts.push('angka');
    }

    if (rules.symbols) {
        parts.push('simbol');
    }

    const list =
        parts.length > 1
            ? `${parts.slice(0, -1).join(', ')} dan ${parts.at(-1)}`
            : parts[0];

    return `Minimal ${rules.min} karakter. Gunakan ${list}.`;
}
