import {
    Brain,
    ChevronDown,
    CircleHelp,
    Code,
    FileText,
    FlaskConical,
    Image,
    PenLine,
    Search,
    Terminal,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';

import { cn } from '@/lib/utils';
import type { ActivityEntry, ActivityKind, QuestionRound } from '../types';
import { AnsweredQuestions } from './answered-questions';

/** Entries shown while the agent works; older ones fold behind a toggle. */
const RECENT = 6;

const icons: Record<ActivityKind, LucideIcon> = {
    thought: Brain,
    read: FileText,
    view: Image,
    run: Terminal,
    write: PenLine,
    validate: FlaskConical,
    ask: CircleHelp,
    language: Code,
    search: Search,
};

function useSecondsSince(iso: string): number {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const timer = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, []);

    return Math.max(0, Math.floor((now - new Date(iso).getTime()) / 1000));
}

function Elapsed({ since }: { since: string }) {
    const seconds = useSecondsSince(since);

    // Short waits need no counter; long ones (writing the problem) show it moves.
    if (seconds < 5) {
        return null;
    }

    return <span className="tabular-nums"> · {seconds} dtk</span>;
}

/**
 * A question round in the feed: the AI's first question, then the answer,
 * the wait for one, or that it went unanswered. The full questions and the
 * options offered fold behind a toggle.
 */
function QuestionEntry({
    entry,
    round,
    waiting,
}: {
    entry: ActivityEntry;
    round: QuestionRound;
    waiting: boolean;
}) {
    const extra = round.questions.length - 1;

    return (
        <li className="flex items-start gap-2 text-xs">
            <CircleHelp
                className="mt-px size-3.5 shrink-0 text-warning"
                aria-hidden="true"
            />
            <div className="flex min-w-0 flex-col gap-0.5">
                <span className="font-medium text-foreground">
                    AI bertanya: {round.questions[0]?.question ?? entry.text}
                    {extra > 0 && (
                        <span className="font-normal text-muted-foreground">
                            {' '}
                            (+{extra} pertanyaan lagi)
                        </span>
                    )}
                </span>
                {round.answers ? (
                    <>
                        <span className="text-muted-foreground">
                            Kamu jawab:{' '}
                            <span className="text-foreground">
                                {round.answers.join('; ')}
                            </span>
                        </span>
                        <AnsweredQuestions
                            questions={round.questions}
                            answers={round.answers}
                        />
                    </>
                ) : waiting ? (
                    <span className="text-warning">Menunggu jawabanmu</span>
                ) : (
                    <span className="text-muted-foreground">Tidak dijawab</span>
                )}
            </div>
        </li>
    );
}

function Entry({ entry, current }: { entry: ActivityEntry; current: boolean }) {
    const Icon = icons[entry.kind] ?? Terminal;
    const thought = entry.kind === 'thought';

    return (
        <li
            className={cn(
                'flex items-start gap-2 text-xs',
                thought ? 'text-muted-foreground' : 'text-foreground',
                entry.kind === 'ask' && 'text-warning',
                entry.tone === 'ok' && 'text-success',
                entry.tone === 'fail' && 'text-destructive',
            )}
        >
            <Icon className="mt-px size-3.5 shrink-0" aria-hidden="true" />
            <span className={cn('min-w-0', current && 'shimmer')}>
                {entry.text || 'Berpikir'}
                {current && <Elapsed since={entry.at} />}
            </span>
        </li>
    );
}

/**
 * What the agent is doing under "Menyusun soal": the titles of its thoughts,
 * the actions it takes (reading material, running code, validating), and
 * the questions it asked the user, in the order they happened.
 * Only the entry in progress shimmers.
 */
export function ActivityFeed({
    activity,
    working,
    rounds,
    waiting,
}: {
    activity: ActivityEntry[];
    working: boolean;
    rounds: QuestionRound[];
    /** The AI waits for an answer to its latest round. */
    waiting: boolean;
}) {
    const [expanded, setExpanded] = useState(false);
    // Watched while it ran: keep the recent entries when it ends. Opened
    // after it ended: start folded behind the toggle.
    const [watched] = useState(working);

    if (activity.length === 0) {
        return null;
    }

    // Questions and answers stay in view even when the rest is folded.
    const from = expanded
        ? 0
        : working || watched
          ? Math.max(0, activity.length - RECENT)
          : activity.length;
    const shown = activity.filter(
        (entry, index) => index >= from || entry.round !== undefined,
    );
    const hidden = activity.length - shown.length;
    const lastRound = rounds.length - 1;

    return (
        <div className="mt-2 flex flex-col gap-2 border-l pl-3">
            {(hidden > 0 || expanded) && (
                <button
                    type="button"
                    aria-expanded={expanded}
                    onClick={() => setExpanded(!expanded)}
                    className="flex items-center gap-1 self-start text-xs text-muted-foreground hover:text-foreground"
                >
                    <ChevronDown
                        className={cn(
                            'size-3.5 transition-transform',
                            expanded && 'rotate-180',
                        )}
                        aria-hidden="true"
                    />
                    {expanded
                        ? 'Sembunyikan aktivitas'
                        : shown.length > 0
                          ? `${hidden} aktivitas lainnya`
                          : `Lihat aktivitas AI (${activity.length})`}
                </button>
            )}
            {shown.length > 0 && (
                <ol className="flex flex-col gap-1.5" aria-live="off">
                    {shown.map((entry, index) => {
                        const round =
                            entry.round !== undefined
                                ? rounds[entry.round]
                                : undefined;

                        return round ? (
                            <QuestionEntry
                                key={`${entry.at}-${index}`}
                                entry={entry}
                                round={round}
                                waiting={waiting && entry.round === lastRound}
                            />
                        ) : (
                            <Entry
                                key={`${entry.at}-${index}`}
                                entry={entry}
                                current={working && index === shown.length - 1}
                            />
                        );
                    })}
                </ol>
            )}
        </div>
    );
}
