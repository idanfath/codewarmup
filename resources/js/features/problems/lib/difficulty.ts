export type Difficulty = 'mudah' | 'sedang' | 'sulit';

type BadgeTone = 'success' | 'warning' | 'destructive';

export const difficultyLabel: Record<Difficulty, string> = {
  mudah: 'Mudah',
  sedang: 'Sedang',
  sulit: 'Sulit',
};

export const difficultyTone: Record<Difficulty, BadgeTone> = {
  mudah: 'success',
  sedang: 'warning',
  sulit: 'destructive',
};

export type ProblemStatus = 'passed' | 'gave_up' | 'in_progress';

export const problemStatusLabel: Record<ProblemStatus, string> = {
  passed: 'Lolos',
  gave_up: 'Menyerah',
  in_progress: 'Sedang dikerjakan',
};

export const problemStatusTone: Record<ProblemStatus, BadgeTone> = {
  passed: 'success',
  gave_up: 'destructive',
  in_progress: 'warning',
};
