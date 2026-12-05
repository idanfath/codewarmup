import type { LanguageId } from '@/components/brand/languages';
import type { Difficulty } from '@/features/problems/lib/difficulty';

/** Mirrors App\Enums\TestVerdict. */
export type TestVerdict =
    'passed' | 'wrong' | 'runtime_error' | 'timeout' | 'compile_error';

/** One test shown in full: a sample, or the first failed test of a submit. */
export type TestDetail = {
    position: number;
    verdict: TestVerdict;
    input: string;
    expected: string;
    actual: string;
    stderr: string;
};

export type SubmitSummary = {
    number: number;
    language: LanguageId;
    passed: number;
    total: number;
    verdicts: TestVerdict[];
    firstFailure: TestDetail | null;
    createdAt: string | null;
};

export type ProblemHeader = {
    id: number;
    title: string;
    difficulty: Difficulty;
    topics: string[];
    /** The page this problem was generated on; null for seeded problems. */
    generationUrl: string | null;
};

/** Props of app/attempts/work (AttemptPresenter::work). */
export type WorkPageProps = {
    problem: ProblemHeader & {
        statementMd: string;
        timeLimitMs: number;
        /** The one language this problem is solved in. */
        language: LanguageId;
        /** Input-reading code written for this problem; null uses the language template. */
        starterCode: string | null;
        hintCount: number;
        samples: { position: number; input: string; output: string }[];
    };
    attempt: {
        id: number;
        number: number;
        language: LanguageId;
        drafts: Partial<Record<LanguageId, string>>;
        startedAt: string;
        submitCount: number;
        hints: { level: number; text: string }[];
    };
    lastSubmit: SubmitSummary | null;
};

export type ScoreBreakdown = {
    passed: boolean;
    base: number;
    hint_penalty: number;
    submit_penalty: number;
    total: number;
};

/** A file the problem was made from; cited in the chat as [[file:N#pP]]. */
export type ReviewMaterial = {
    number: number;
    name: string;
    kind: 'pdf' | 'image';
    pageCount: number;
    url: string;
};

export type ReviewMessage = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    /** The AI's thought summaries (Markdown), growing while it streams. */
    thinking: string | null;
    /** 'streaming' while the AI writes; the content grows on each poll. */
    status: 'streaming' | 'done' | 'failed';
    suggestions: string[];
    /** What the AI did while writing: web searches and code runs. */
    activity: ReviewActivity[];
    /** A warning the AI gave on this reply, or the closing of the chat. */
    notice: ReviewNotice | null;
};

export type ReviewActivity = {
    kind: 'search' | 'run' | 'read';
    text: string;
    /** Set once a code run finished. */
    tone?: 'ok' | 'fail';
};

export type ReviewNotice =
    | { type: 'warning'; number: number; reason: string }
    | { type: 'closed'; reason: string };

/** Props of app/attempts/review (AttemptPresenter::review). */
export type ReviewPageProps = {
    problem: ProblemHeader & {
        statementMd: string;
        editorialMd: string;
        hintCount: number;
        testCount: number;
        /** The editorial's reference solution, always Python. */
        referenceSolution: { language: LanguageId; code: string };
        bruteForceSolution: { language: LanguageId; code: string } | null;
    };
    attempt: {
        id: number;
        number: number;
        status: 'passed' | 'gave_up';
        score: number;
        breakdown: ScoreBreakdown | null;
        startedAt: string;
        finishedAt: string | null;
    };
    submits: (SubmitSummary & { code: string })[];
    hints: {
        level: number;
        afterSubmits: number;
        at: string | null;
        text: string;
    }[];
    /** Set while another attempt runs: Ulangi soal is blocked (F-17). */
    runningAttemptUrl: string | null;
    materials: ReviewMaterial[];
    chat: {
        messages: ReviewMessage[];
        busy: boolean;
        /** Set once the AI closed the chat after two warnings; it stays closed. */
        closed: { reason: string } | null;
        /** Questions left across all review chats in the rolling window. */
        quota: {
            limit: number;
            left: number;
            /** When the next question frees up; set once none are left. */
            nextAt: string | null;
            /** Tester accounts have no limit. */
            unlimited: boolean;
            warnFrom: number;
            windowHours: number;
        };
    };
};
