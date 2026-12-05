import { format, parseISO } from 'date-fns';
import { id } from 'date-fns/locale';

import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

import { formatNumber, formatUsd } from '../lib/format';
import type { DailyCost } from '../types';

/**
 * Estimated AI cost per day as bars, today on the right. Hovering a bar
 * shows the day, its cost and number of calls.
 */
export function CostChart({ days }: { days: DailyCost[] }) {
    const max = Math.max(...days.map((day) => day.cost), 0);
    const labelEvery = days.length > 31 ? 14 : days.length > 14 ? 7 : 1;

    return (
        <div className="flex flex-col gap-2">
            <div className="flex h-36 items-end gap-[3px]">
                {days.map((day) => {
                    const height =
                        max > 0
                            ? Math.max(
                                  (day.cost / max) * 100,
                                  day.cost > 0 ? 3 : 0,
                              )
                            : 0;

                    return (
                        <Tooltip key={day.date}>
                            <TooltipTrigger asChild>
                                <div
                                    className="group flex h-full min-w-0 flex-1 cursor-default items-end rounded-sm hover:bg-muted"
                                    aria-label={`${day.date}: ${formatUsd(day.cost)}`}
                                >
                                    <div
                                        className={
                                            day.cost > 0
                                                ? 'w-full rounded-t-sm bg-primary/80 group-hover:bg-primary'
                                                : 'h-px w-full bg-border'
                                        }
                                        style={
                                            day.cost > 0
                                                ? { height: `${height}%` }
                                                : undefined
                                        }
                                    />
                                </div>
                            </TooltipTrigger>
                            <TooltipContent>
                                <span className="font-semibold">
                                    {format(parseISO(day.date), 'EEEE, d MMM', {
                                        locale: id,
                                    })}
                                </span>
                                <br />
                                {formatUsd(day.cost)} ·{' '}
                                {formatNumber(day.calls)} panggilan
                            </TooltipContent>
                        </Tooltip>
                    );
                })}
            </div>
            <div className="flex gap-[3px] text-[10px] text-muted-foreground">
                {days.map((day, index) => (
                    <span
                        key={day.date}
                        className="min-w-0 flex-1 overflow-visible whitespace-nowrap"
                    >
                        {(days.length - 1 - index) % labelEvery === 0
                            ? format(parseISO(day.date), 'd/M')
                            : ''}
                    </span>
                ))}
            </div>
        </div>
    );
}
