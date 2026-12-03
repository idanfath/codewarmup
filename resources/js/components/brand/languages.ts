import type { ProgrammingLanguage } from '@/types/enum';

export type LanguageId = ProgrammingLanguage;

export type LanguageInfo = {
  id: LanguageId;
  label: string;
  monogram: string;
  /** Tile classes (background and text), token or utility based. */
  color: string;
};

export const languages: Record<LanguageId, LanguageInfo> = {
  python: { id: 'python', label: 'Python 3', monogram: 'Py', color: 'bg-sky-700 text-cream' },
  cpp: { id: 'cpp', label: 'C++', monogram: 'C+', color: 'bg-blue-900 text-cream' },
  java: { id: 'java', label: 'Java', monogram: 'Jv', color: 'bg-amber-800 text-cream' },
  javascript: { id: 'javascript', label: 'JavaScript', monogram: 'JS', color: 'bg-yellow-400 text-ink' },
  c: { id: 'c', label: 'C', monogram: 'C', color: 'bg-slate-600 text-cream' },
  go: { id: 'go', label: 'Go', monogram: 'Go', color: 'bg-cyan-600 text-cream' },
};

export const languageList: LanguageInfo[] = Object.values(languages);
