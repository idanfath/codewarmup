const integer = new Intl.NumberFormat('id-ID');
const compact = new Intl.NumberFormat('id-ID', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

/** "12.345" */
export function formatNumber(value: number): string {
    return integer.format(value);
}

/** "1,2 jt" for token counts; small numbers stay exact. */
export function formatTokens(value: number): string {
    return value < 10_000 ? integer.format(value) : compact.format(value);
}

/**
 * Estimated cost in dollars. Small amounts keep more decimals so a few
 * cents of usage does not read as $0.00.
 */
export function formatUsd(value: number): string {
    const digits = value === 0 ? 2 : value < 0.01 ? 4 : value < 1 ? 3 : 2;

    return `$${value.toLocaleString('en-US', {
        minimumFractionDigits: Math.min(2, digits),
        maximumFractionDigits: digits,
    })}`;
}

/**
 * "4 dtk", "3 mnt 20 dtk", "1 jam 5 mnt". Each number keeps its unit on the
 * same line, so a wrap splits "2 mnt" / "18 dtk", never "18" / "dtk".
 */
export function formatDuration(seconds: number): string {
    return durationText(seconds).replace(/(\d) /g, '$1\u00a0');
}

function durationText(seconds: number): string {
    const s = Math.round(seconds);

    if (s < 60) {
        return `${s} dtk`;
    }

    if (s < 3600) {
        const rest = s % 60;

        return rest ? `${Math.floor(s / 60)} mnt ${rest} dtk` : `${s / 60} mnt`;
    }

    const minutes = Math.floor((s % 3600) / 60);

    return minutes
        ? `${Math.floor(s / 3600)} jam ${minutes} mnt`
        : `${Math.floor(s / 3600)} jam`;
}

/** "12,4 MB" */
export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const units = ['KB', 'MB', 'GB'];
    let value = bytes / 1024;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return `${value.toLocaleString('id-ID', { maximumFractionDigits: 1 })} ${units[unit]}`;
}
