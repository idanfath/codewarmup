import type { TestVerdict } from '../types';

export const verdictLabel: Record<TestVerdict, string> = {
    passed: 'Lolos',
    wrong: 'Jawaban salah',
    runtime_error: 'Error saat berjalan',
    timeout: 'Melebihi batas waktu',
    compile_error: 'Gagal compile',
};

export function chipStatus(verdict: TestVerdict): 'passed' | 'failed' {
    return verdict === 'passed' ? 'passed' : 'failed';
}

/** "1 detik", "1,5 detik". */
export function formatSeconds(ms: number): string {
    return `${(ms / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} detik`;
}
