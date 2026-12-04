import { Link } from '@inertiajs/react';

import { ScoreText } from '@/components/brand/score-text';
import { Markdown } from '@/components/markdown';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import app from '@/routes/app';

import type { ReviewPageProps } from '../types';

/** Placeholder review; the full page (Figma 05) replaces it. */
export function ReviewPage({ problem, attempt }: ReviewPageProps) {
    return (
        <div className="mx-auto flex w-full max-w-3xl flex-col gap-5">
            <h1 className="font-heading text-2xl font-bold">{problem.title}</h1>
            <Card className="gap-2 p-5">
                <ScoreText score={attempt.score} className="text-4xl" />
            </Card>
            <Card className="p-5">
                <Markdown>{problem.editorialMd}</Markdown>
            </Card>
            <Button asChild variant="outline" className="self-start">
                <Link href={app.problems.index()}>Soal Saya</Link>
            </Button>
        </div>
    );
}
