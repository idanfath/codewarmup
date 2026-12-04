import { BrandFlame } from '@/components/brand/brand-flame';
import { ScoreText } from '@/components/brand/score-text';
import { Card } from '@/components/ui/card';
import type { DashboardData } from '../types';

export function StatsCard({ data }: { data: DashboardData }) {
    return (
        <Card className="grid grid-cols-3 gap-4 max-md:hidden">
            <div className="flex flex-col gap-1">
                <span className="font-heading text-3xl font-bold">
                    {data.stats.solved}
                </span>
                <span className="text-xs text-muted-foreground">
                    Soal selesai
                </span>
            </div>
            <div className="flex flex-col gap-1">
                <ScoreText
                    score={data.stats.averageScore}
                    className="text-3xl"
                />
                <span className="text-xs text-muted-foreground">
                    Rata-rata skor
                </span>
            </div>
            <div className="flex flex-col gap-1">
                <span className="flex items-center gap-2 font-heading text-3xl font-bold">
                    {data.streak.current}
                    <BrandFlame className="size-4" />
                </span>
                <span className="text-xs text-muted-foreground">
                    Hari beruntun
                </span>
            </div>
        </Card>
    );
}
