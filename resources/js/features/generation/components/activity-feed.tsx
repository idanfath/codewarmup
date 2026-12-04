import { ChevronDown } from 'lucide-react';
import { useEffect, useState } from 'react';

import { cn } from '@/lib/utils';
import type { ActivityEntry } from '../types';

/** Entries shown while the agent works; older ones fold behind a toggle. */
const RECENT = 6;

/** Gemini thought summaries open with a bold title: "**Memilih ide**\n\n...". */
function splitThought(text: string): { title: string | null; body: string } {
    const match = text.match(/^\s*\*\*(.+?)\*\*\s*/);
    const body = (match ? text.slice(match[0].length) : text)
        .replaceAll('**', '')
        .trim();

    return { title: match ? match[1].trim() : null, body };
}

function useSecondsSince(iso: string, ticking: boolean): number {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        if (!ticking) {
            return;
        }

        const timer = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, [ticking]);

    return Math.max(0, Math.floor((now - new Date(iso).getTime()) / 1000));
}

function Elapsed({ since }: { since: string }) {
    const seconds = useSecondsSince(since, true);

    // Short waits need no counter; long ones (writing the problem) show it moves.
    if (seconds < 5) {
        return null;
    }

    return (
        <span className="text-muted-foreground tabular-nums">
            {' '}
            · {seconds} dtk
        </span>
    );
}

function Entry({
    entry,
    current,
    latestThought,
}: {
    entry: ActivityEntry;
    current: boolean;
    latestThought: boolean;
}) {
    if (entry.kind === 'thought') {
        const { title, body } = splitThought(entry.text);

        return (
            <li className="flex flex-col gap-0.5">
                <p
                    className={cn(
                        'text-xs font-medium text-muted-foreground',
                        current && 'shimmer',
                    )}
                >
                    {title ?? 'Berpikir'}
                    {current && <Elapsed since={entry.at} />}
                </p>
                {latestThought && body && (
                    <p className="line-clamp-4 text-xs text-muted-foreground/80">
                        {body}
                    </p>
                )}
            </li>
        );
    }

    return (
        <li
            className={cn(
                'text-xs',
                entry.tone === 'ok' && 'text-success',
                entry.tone === 'fail' && 'text-destructive',
                !entry.tone && 'text-foreground',
                current && 'shimmer',
            )}
        >
            {entry.text}
            {current && <Elapsed since={entry.at} />}
        </li>
    );
}

/**
 * What the agent is doing under "Menyusun soal": its thought summaries and
 * the actions it takes (reading material, running code, validating). The
 * last entry shimmers while the job runs.
 */
export function ActivityFeed({
    activity,
    working,
}: {
    activity: ActivityEntry[];
    working: boolean;
}) {
    const [expanded, setExpanded] = useState(false);
    // Watched while it ran: keep the recent entries when it ends. Opened
    // after it ended: start folded behind the toggle.
    const [watched] = useState(working);

    if (activity.length === 0) {
        return null;
    }

    const shown = expanded
        ? activity
        : working || watched
          ? activity.slice(-RECENT)
          : [];
    const hidden = activity.length - shown.length;
    let latestThought = -1;
    shown.forEach((entry, index) => {
        if (entry.kind === 'thought') {
            latestThought = index;
        }
    });

    return (
        <div className="mt-2 flex flex-col gap-2 border-l pl-3">
            {hidden > 0 && (
                <button
                    type="button"
                    onClick={() => setExpanded(true)}
                    className="flex items-center gap-1 self-start text-xs text-muted-foreground hover:text-foreground"
                >
                    <ChevronDown className="size-3.5" aria-hidden="true" />
                    {shown.length > 0
                        ? `${hidden} aktivitas sebelumnya`
                        : `Lihat aktivitas AI (${activity.length})`}
                </button>
            )}
            {shown.length > 0 && (
                <ol className="flex flex-col gap-1.5" aria-live="off">
                    {shown.map((entry, index) => (
                        <Entry
                            key={`${entry.at}-${index}`}
                            entry={entry}
                            current={working && index === shown.length - 1}
                            latestThought={
                                index === latestThought &&
                                (working || watched || expanded)
                            }
                        />
                    ))}
                </ol>
            )}
        </div>
    );
}
