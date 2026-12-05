import type { LanguageId } from '@/components/brand/languages';
import type { Difficulty } from '@/features/problems/lib/difficulty';
import type { GenerationStatus, GenerationStep } from '@/types/enum.generated';

export type QuestionOption = { label: string; description: string | null };

export type Question = { question: string; options: QuestionOption[] };

export type FailureReason =
    | 'validation_failed'
    | 'agent_stopped'
    | 'runner_unavailable'
    | 'error'
    | 'declined';

export type ActivityKind =
    | 'thought'
    | 'read'
    | 'view'
    | 'run'
    | 'write'
    | 'validate'
    | 'ask'
    | 'language'
    | 'search';

export type ActivityEntry = {
    kind: ActivityKind;
    text: string;
    at: string;
    tone?: 'ok' | 'fail';
    /** On an "ask" line: the question round it shows. */
    round?: number;
};

export type QuestionRound = {
    questions: Question[];
    /** null while the AI waits, or when the round was never answered. */
    answers: string[] | null;
};

export type Generation = {
    id: number;
    status: GenerationStatus;
    description: string;
    /** Whether the AI may search the web; "Buat ulang" starts from it. */
    webSearch: boolean;
    /** The problem's language; "Buat ulang" starts from it. */
    language: LanguageId;
    materials: { name: string; kind: 'pdf' | 'image' }[];
    pageCount: number;
    previousProblemCount: number;
    progress: GenerationStep[];
    activity: ActivityEntry[];
    questions: Question[] | null;
    answers: string[] | null;
    questionRounds: QuestionRound[];
    answerDeadline: string | null;
    submissions: number;
    maxSubmissions: number;
    draft: { title: string; difficulty: Difficulty | null } | null;
    failureReason: FailureReason | null;
    declineReason: string | null;
    failedFiles: string[];
    problem: {
        title: string;
        difficulty: Difficulty;
        topics: string[];
        summary: string;
        testCount: number;
        timeLimitMs: number;
        language: LanguageId;
        attemptUrl: string | null;
    } | null;
};

/** A generation still in progress, shown above the problem lists. */
export type ActiveGeneration = {
    url: string;
    status: string;
    title: string;
};
