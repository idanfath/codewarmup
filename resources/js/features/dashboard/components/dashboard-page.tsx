import type { DashboardData } from '../types';
import { ContinueCard } from './continue-card';
import { DashboardHero } from './dashboard-hero';
import { GenerateCard } from './generate-card';
import { RecentProblems } from './recent-problems';
import { StatsCard } from './stats-card';

export function DashboardPage({ data }: { data: DashboardData }) {
    return (
        <div className="mx-auto flex w-full max-w-[1000px] flex-col gap-6 max-md:gap-4">
            <DashboardHero data={data} />
            <div className="grid gap-6 max-md:gap-4 lg:grid-cols-[1fr_380px]">
                <GenerateCard
                    activeGeneration={data.activeGeneration}
                    runningAttemptUrl={data.continueAttempt?.url ?? null}
                    quota={data.generationQuota}
                />
                <div
                    className={`flex flex-col gap-6 max-md:gap-4 ${data.continueAttempt ? '' : 'max-md:hidden'}`}
                >
                    <StatsCard data={data} />
                    <ContinueCard attempt={data.continueAttempt} />
                </div>
            </div>
            <RecentProblems
                problems={data.recentProblems}
                activeGeneration={data.activeGeneration}
            />
        </div>
    );
}
