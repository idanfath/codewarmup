import { Check, ChevronDown } from 'lucide-react';
import { useState } from 'react';

import { cn } from '@/lib/utils';
import type { Question } from '../types';

/**
 * The AI's questions after they were answered, folded under the step: the
 * options it offered, with the one picked (or the user's own words) marked.
 */
export function AnsweredQuestions({
    questions,
    answers,
}: {
    questions: Question[];
    answers: string[];
}) {
    const [open, setOpen] = useState(false);

    return (
        <div className="mt-2 flex flex-col gap-2">
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen(!open)}
                className="flex items-center gap-1 self-start text-xs text-muted-foreground hover:text-foreground"
            >
                <ChevronDown
                    className={cn(
                        'size-3.5 transition-transform',
                        open && 'rotate-180',
                    )}
                    aria-hidden="true"
                />
                {open
                    ? 'Sembunyikan pertanyaan'
                    : 'Lihat pertanyaan dan pilihan'}
            </button>
            {open && (
                <div className="flex flex-col gap-4 border-l pl-3">
                    {questions.map((question, index) => {
                        const answer = answers[index] ?? '';
                        const picked = question.options.some(
                            (option) => option.label === answer,
                        );

                        return (
                            <div
                                key={question.question}
                                className="flex flex-col gap-1.5"
                            >
                                <p className="text-sm font-medium">
                                    {question.question}
                                </p>
                                <ul className="flex flex-col gap-1">
                                    {question.options.map((option) => {
                                        const chosen = option.label === answer;

                                        return (
                                            <li
                                                key={option.label}
                                                className={cn(
                                                    'flex items-start gap-2 text-xs',
                                                    chosen
                                                        ? 'font-medium text-foreground'
                                                        : 'text-muted-foreground',
                                                )}
                                            >
                                                <span className="mt-px grid size-3.5 shrink-0 place-items-center">
                                                    {chosen ? (
                                                        <Check
                                                            className="size-3.5 text-success"
                                                            aria-label="Dipilih"
                                                        />
                                                    ) : (
                                                        <span className="size-1.5 rounded-full bg-border" />
                                                    )}
                                                </span>
                                                <span>
                                                    {option.label}
                                                    {option.description && (
                                                        <span className="text-muted-foreground">
                                                            {' '}
                                                            ·{' '}
                                                            {option.description}
                                                        </span>
                                                    )}
                                                </span>
                                            </li>
                                        );
                                    })}
                                </ul>
                                {!picked && answer && (
                                    <p className="text-xs">
                                        <span className="text-muted-foreground">
                                            Jawabanmu sendiri:
                                        </span>{' '}
                                        {answer}
                                    </p>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
