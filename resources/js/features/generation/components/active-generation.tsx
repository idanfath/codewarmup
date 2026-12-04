import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';

import type { ActiveGeneration } from '../types';

function StatusBadge({ generation }: { generation: ActiveGeneration }) {
    return generation.status === 'awaiting_answer' ? (
        <Badge variant="warning" dot>
            Perlu jawabanmu
        </Badge>
    ) : (
        <Badge variant="accent" dot>
            Sedang dibuat
        </Badge>
    );
}

/** Top row of the dashboard's Soal terbaru while a problem is generated. */
export function ActiveGenerationRow({
    generation,
}: {
    generation: ActiveGeneration;
}) {
    return (
        <li className="flex items-center justify-between gap-4 border-t py-4 first:border-t-0 first:pt-0 last:pb-0 max-md:py-3">
            <div className="flex min-w-0 flex-col gap-2">
                <Link
                    href={generation.url}
                    className="truncate font-semibold outline-none hover:underline focus-visible:underline"
                >
                    {generation.title}
                </Link>
                <span>
                    <StatusBadge generation={generation} />
                </span>
            </div>
            <Link
                href={generation.url}
                className="shrink-0 text-sm font-semibold text-ember-text outline-none hover:underline focus-visible:underline"
            >
                Lihat progres{' '}
                <ArrowRight className="inline size-3.5" aria-hidden="true" />
            </Link>
        </li>
    );
}

/** First card in Soal Saya while a problem is generated. */
export function ActiveGenerationCard({
    generation,
}: {
    generation: ActiveGeneration;
}) {
    return (
        <Card className="flex-row items-center justify-between gap-4 border-dashed p-5 max-md:flex-col max-md:items-stretch max-md:p-4">
            <div className="flex min-w-0 flex-col gap-2">
                <h2 className="truncate font-heading text-lg font-bold">
                    {generation.title}
                </h2>
                <span>
                    <StatusBadge generation={generation} />
                </span>
            </div>
            <Button asChild variant="outline" className="shrink-0">
                <Link href={generation.url}>Lihat progres</Link>
            </Button>
        </Card>
    );
}
