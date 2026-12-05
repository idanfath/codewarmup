import { usePage } from '@inertiajs/react';
import { BrandFlame } from '@/components/brand/brand-flame';

import { CampfireArt } from '@/components/brand/campfire-art';
import { TesterBadge } from '@/components/layout/tester-badge';
import { cn } from '@/lib/utils';
import { formatHeroDate, heroSubtitle } from '../lib/format';
import type { DashboardData, WeekDay } from '../types';

/**
 * Dates of the done days that belong to the current streak: the unbroken run
 * ending today, or yesterday while today is still open. Earlier done days
 * this week are shown greyed out.
 */
function currentStreakDates(week: WeekDay[]): Set<string> {
    const dates = new Set<string>();
    let index = week.findLastIndex((day) => day.status !== 'upcoming');

    if (week[index]?.status === 'today') {
        index--;
    }

    while (index >= 0 && week[index].status === 'done') {
        dates.add(week[index].date);
        index--;
    }

    return dates;
}

function WeekRow({ week, compact }: { week: WeekDay[]; compact?: boolean }) {
    const streakDates = currentStreakDates(week);

    return (
        <ol className={cn('flex', compact ? 'justify-between gap-2' : 'gap-3')}>
            {week.map((day) => {
                const inStreak = streakDates.has(day.date);

                return (
                    <li
                        key={day.date}
                        className="flex flex-col items-center gap-2"
                    >
                        <span
                            data-status={day.status}
                            data-in-streak={inStreak || undefined}
                            className={cn(
                                'grid place-items-center rounded-full',
                                compact ? 'size-8' : 'size-10',
                                day.status === 'done' &&
                                    (inStreak ? 'bg-ember' : 'bg-cream/20'),
                                day.status === 'today' &&
                                    'border-2 border-dashed border-ember',
                                (day.status === 'missed' ||
                                    day.status === 'upcoming') &&
                                    'bg-cream/10',
                            )}
                        >
                            {day.status === 'done' && (
                                <BrandFlame
                                    tone="mono"
                                    className={cn(
                                        'size-4',
                                        inStreak
                                            ? 'text-primary-foreground'
                                            : 'text-cream/50',
                                    )}
                                />
                            )}
                            {day.status === 'today' && (
                                <BrandFlame
                                    tone="mono"
                                    className="size-4 text-ember"
                                />
                            )}
                        </span>
                        <span className="font-mono text-xs text-cream/60">
                            {day.label}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}

export function DashboardHero({ data }: { data: DashboardData }) {
    const { streak } = data;
    const { auth } = usePage().props;

    return (
        <>
            <section
                aria-label="Ringkasan hari ini"
                className="relative hidden overflow-hidden rounded-3xl border border-cream/10 bg-ink p-9 text-cream md:block"
            >
                <div
                    aria-hidden="true"
                    className="absolute inset-y-0 right-0 w-1/2 dot-grid"
                />
                <CampfireArt className="absolute top-1/2 right-14 hidden -translate-y-1/2 lg:block" />
                <div className="relative flex flex-col gap-4">
                    <div className="flex items-center gap-3">
                        <p className="font-mono text-xs tracking-wider text-flame-amber">
                            {formatHeroDate(data.today)}
                        </p>
                        <TesterBadge user={auth.user} />
                    </div>
                    <h1 className="font-heading text-4xl font-bold tracking-tight">
                        Selamat datang kembali, {data.firstName}.
                    </h1>
                    <p className="max-w-xl text-cream/80">
                        {heroSubtitle(streak.current, streak.todayDone)}
                    </p>
                    <WeekRow week={streak.week} />
                </div>
            </section>

            <section
                aria-label="Ringkasan hari ini"
                className="flex flex-col gap-4 rounded-3xl border border-cream/10 bg-ink p-4 text-cream md:hidden"
            >
                <div className="flex items-center justify-between gap-3">
                    <h1 className="flex items-center gap-2 font-heading text-lg font-bold">
                        <BrandFlame className="size-5" />
                        {streak.current} hari beruntun
                    </h1>
                    <TesterBadge user={auth.user} />
                </div>
                <WeekRow week={streak.week} compact />
            </section>
        </>
    );
}
