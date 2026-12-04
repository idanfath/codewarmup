import type { Difficulty, ProblemStatus } from './lib/difficulty';

export type ProblemAttemptSummary = {
  number: number;
  status: ProblemStatus;
  score: number | null;
  /** ISO time the attempt finished, or started while still running. */
  at: string;
  /** Review page (finished) or problem page (running); null until those exist. */
  url: string | null;
};

export type ProblemListItem = {
  id: number;
  title: string;
  difficulty: Difficulty;
  topic: string | null;
  firstAttemptScore: number | null;
  attempts: ProblemAttemptSummary[];
};
