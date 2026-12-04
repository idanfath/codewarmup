import { Link } from '@inertiajs/react';

import { languages } from '@/components/brand/languages';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    difficultyLabel,
    difficultyTone,
} from '@/features/problems/lib/difficulty';
import type { Generation } from '../types';

export function ReadyCard({
    problem,
}: {
    problem: NonNullable<Generation['problem']>;
}) {
    return (
        <Card className="gap-3 border-primary max-md:p-4">
            <h2 className="font-heading text-2xl font-bold tracking-tight max-md:text-xl">
                {problem.title}
            </h2>
            <div className="flex flex-wrap gap-2">
                <Badge variant={difficultyTone[problem.difficulty]}>
                    {difficultyLabel[problem.difficulty]}
                </Badge>
                {problem.topics.map((topic) => (
                    <Badge key={topic} variant="accent">
                        {topic}
                    </Badge>
                ))}
                <Badge variant="neutral">{problem.testCount} test</Badge>
            </div>
            <p className="text-sm text-muted-foreground">{problem.summary}</p>
            {problem.editorLanguage && (
                <p className="text-sm text-muted-foreground">
                    Editor dibuka dalam{' '}
                    <span className="font-medium text-foreground">
                        {languages[problem.editorLanguage].label}
                    </span>
                    {problem.editorLanguageReason &&
                        ` karena ${problem.editorLanguageReason}`}
                    . Kamu tetap bisa ganti bahasa.
                </p>
            )}
            {problem.attemptUrl && (
                <div className="flex justify-end">
                    <Button size="lg" className="max-md:w-full" asChild>
                        <Link href={problem.attemptUrl}>Mulai mengerjakan</Link>
                    </Button>
                </div>
            )}
        </Card>
    );
}
