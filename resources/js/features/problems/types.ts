import type { Difficulty, ProblemStatus } from './lib/difficulty';

export type ProblemAttemptSummary = {
    number: number;
    status: ProblemStatus;
    score: number | null;
    /** ISO time the attempt finished, or started while still running. */
    at: string;
    /** The attempt's page: problem page while running, review once finished. */
    url: string;
};

export type ProblemListItem = {
    id: number;
    title: string;
    difficulty: Difficulty;
    topic: string | null;
    /** The generation page; null for seeded problems. */
    generationUrl: string | null;
    firstAttemptScore: number | null;
    attempts: ProblemAttemptSummary[];
};
