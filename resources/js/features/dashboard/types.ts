import type { ActiveGeneration } from '@/features/generation/types';
import type {
    Difficulty,
    ProblemStatus,
} from '@/features/problems/lib/difficulty';

export type WeekDay = {
    date: string;
    label: 'S' | 'R' | 'K' | 'J' | 'M';
    status: 'done' | 'today' | 'missed' | 'upcoming';
};

export type TestStatus = 'passed' | 'failed' | 'pending';

export type ContinueAttempt = {
    title: string;
    topic: string;
    difficulty: Difficulty;
    passed: number;
    total: number;
    tests: TestStatus[];
    submitCount: number;
    startedAt: string;
    url: string;
};

export type RecentProblem = {
    id: number;
    title: string;
    topic: string;
    difficulty: Difficulty;
    attemptCount: number;
    status: ProblemStatus;
    score: number | null;
    url: string;
};

export type DashboardData = {
    firstName: string;
    /** ISO date in the app timezone. */
    today: string;
    streak: {
        current: number;
        todayDone: boolean;
        week: WeekDay[];
    };
    stats: { solved: number; averageScore: number | null };
    continueAttempt: ContinueAttempt | null;
    recentProblems: RecentProblem[];
    /** A generation still in progress; a new one waits for it (F-17). */
    activeGeneration: ActiveGeneration | null;
    /** Generations left today out of the daily limit. */
    /** Null for admin accounts, which cannot generate. */
    generationQuota: {
        left: number;
        limit: number;
        unlimited?: boolean;
    } | null;
};
