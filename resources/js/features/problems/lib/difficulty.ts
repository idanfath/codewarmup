// Keys match the backend enums (App\Enums\Difficulty, App\Enums\AttemptStatus).
export type Difficulty = 'easy' | 'medium' | 'hard';

type BadgeTone = 'success' | 'warning' | 'destructive';

export const difficultyLabel: Record<Difficulty, string> = {
    easy: 'Mudah',
    medium: 'Sedang',
    hard: 'Sulit',
};

export const difficultyTone: Record<Difficulty, BadgeTone> = {
    easy: 'success',
    medium: 'warning',
    hard: 'destructive',
};

export type ProblemStatus = 'passed' | 'gave_up' | 'running';

export const problemStatusLabel: Record<ProblemStatus, string> = {
    passed: 'Lolos',
    gave_up: 'Menyerah',
    running: 'Sedang dikerjakan',
};

export const problemStatusTone: Record<ProblemStatus, BadgeTone> = {
    passed: 'success',
    gave_up: 'destructive',
    running: 'warning',
};
