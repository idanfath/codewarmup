import type { StepStatus } from '@/components/brand/step-list';
import { difficultyLabel } from '@/features/problems/lib/difficulty';
import type { Generation } from '../types';

export type Step = {
    key: string;
    title: string;
    description?: string;
    status: StepStatus;
    badge?: string;
};

const ACTIVE = ['queued', 'running'];

/**
 * The steps shown on the progress page, derived from the job's status and
 * the progress steps the backend recorded.
 */
export function generationSteps(generation: Generation): Step[] {
    const { status, progress, submissions, maxSubmissions } = generation;
    const reached = (step: string) => progress.includes(step as never);
    const last = progress[progress.length - 1];
    const active = ACTIVE.includes(status);
    const succeeded = status === 'succeeded';
    const steps: Step[] = [];

    if (generation.materials.length > 0) {
        const done = reached('checking_previous') || succeeded;
        steps.push({
            key: 'material',
            title: 'Membaca materi',
            description: `${generation.materials.length} file, ${generation.pageCount} halaman`,
            status: done ? 'done' : active ? 'running' : 'pending',
            badge: !done && active ? 'Berjalan' : undefined,
        });
    }

    const checked = reached('checking_previous') || succeeded;
    steps.push({
        key: 'previous',
        title: 'Mengecek soal sebelumnya',
        description:
            generation.previousProblemCount > 0
                ? `${generation.previousProblemCount} soal kamu dibandingkan supaya tidak ada yang mirip`
                : 'Ini soal pertamamu',
        // With no material this is the first thing that runs.
        status: checked
            ? 'done'
            : active && generation.materials.length === 0
              ? 'running'
              : 'pending',
    });

    if (generation.questions) {
        const waiting = status === 'awaiting_answer';
        steps.push({
            key: 'question',
            title: 'Pertanyaan dari AI',
            description: generation.answers
                ? `Kamu pilih: ${generation.answers.join('; ')}`
                : waiting
                  ? 'Jawab dulu supaya soalnya pas'
                  : 'Tidak dijawab',
            status: generation.answers
                ? 'done'
                : waiting
                  ? 'active'
                  : 'pending',
            badge: waiting ? 'Menunggu kamu' : undefined,
        });
    }

    const validating = last === 'validating';
    const publishing = last === 'publishing' || succeeded;
    const drafting =
        active &&
        checked &&
        !validating &&
        !publishing &&
        status !== 'awaiting_answer';
    const draftDone = validating || publishing;
    const draft = generation.draft;

    steps.push({
        key: 'draft',
        title: 'Menyusun soal',
        description:
            draftDone && draft?.title
                ? [
                      draft.title,
                      draft.difficulty &&
                          `tingkat ${difficultyLabel[draft.difficulty].toLowerCase()}`,
                  ]
                      .filter(Boolean)
                      .join(', ')
                : submissions > 0 && drafting
                  ? `Memperbaiki soal setelah percobaan ${submissions} belum lolos`
                  : 'Pernyataan, solusi, test, dan hint',
        status: draftDone ? 'done' : drafting ? 'running' : 'pending',
        badge: drafting ? 'Berjalan' : undefined,
    });

    steps.push({
        key: 'validate',
        title: 'Validasi di sandbox',
        description:
            succeeded && generation.problem
                ? `${generation.problem.testCount} dari ${generation.problem.testCount} test cocok, brute force sama dengan reference`
                : validating && active
                  ? `Percobaan ${Math.min(submissions + 1, maxSubmissions)} dari ${maxSubmissions}`
                  : submissions > 0
                    ? `${submissions} dari ${maxSubmissions} percobaan belum lolos`
                    : 'Solusi dijalankan di semua test',
        status: publishing
            ? 'done'
            : validating && active
              ? 'running'
              : status === 'failed' && submissions > 0
                ? 'active'
                : 'pending',
        badge: validating && active ? 'Berjalan' : undefined,
    });

    steps.push({
        key: 'ready',
        title: 'Soal siap',
        description: generation.problem
            ? `Batas waktu ${formatSeconds(generation.problem.timeLimitMs)} per test`
            : undefined,
        status: succeeded
            ? 'done'
            : last === 'publishing' && active
              ? 'running'
              : 'pending',
    });

    // Like the design, only steps already reached are listed.
    return steps.filter((step) => step.status !== 'pending');
}

export function generationHeading(generation: Generation): string {
    const last = generation.progress[generation.progress.length - 1];

    switch (generation.status) {
        case 'succeeded':
            return 'Soalmu siap';
        case 'failed':
            return generation.failureReason === 'declined'
                ? 'Dibatalkan oleh AI'
                : 'Soal belum berhasil dibuat';
        case 'expired':
            return 'Pertanyaannya sudah kedaluwarsa';
        case 'cancelled':
            return 'Generate dibatalkan';
        default:
            return last === 'validating' || last === 'publishing'
                ? 'Hampir siap'
                : 'Menyiapkan soalmu';
    }
}

function formatSeconds(ms: number): string {
    const seconds = ms / 1000;

    return `${Number.isInteger(seconds) ? seconds : seconds.toFixed(1).replace('.', ',')} detik`;
}
