import { cn } from '@/lib/utils';

import { sections } from '../config';

const steps = [
    {
        title: 'Jelaskan atau upload',
        body: 'Tulis topik, lampirkan PDF/foto materi jika ada.',
    },
    {
        title: 'AI menyusun soal',
        body: 'AI bertanya balik bila perlu, test case divalidasi di sandbox.',
    },
    {
        title: 'Kerjakan & submit',
        body: 'Dalam bahasa pilihanmu, runner menilai per test case, hint bertahap.',
    },
    {
        title: 'Review per attempt',
        body: 'Skor, pembahasan, dan chat AI yang membahas kodemu.',
    },
];

export function Steps() {
    return (
        <section
            id={sections.howItWorks}
            aria-labelledby="cara-kerja-title"
            className="scroll-mt-20 border-t bg-background"
        >
            <div className="mx-auto max-w-7xl px-5 py-14 lg:px-12 lg:py-24">
                <h2
                    id="cara-kerja-title"
                    className="font-heading text-3xl font-bold tracking-tight text-balance lg:text-[2.75rem] lg:leading-[1.1]"
                >
                    Dari materi sampai review, empat langkah.
                </h2>
                <ol className="mt-10 grid gap-6 md:grid-cols-2 lg:mt-14 lg:grid-cols-4 lg:gap-8">
                    {steps.map((step, i) => (
                        <li
                            key={step.title}
                            className={cn(
                                'flex gap-4 border-t-2 pt-5 lg:flex-col lg:gap-3',
                                i === 0 ? 'border-ember' : 'border-border',
                            )}
                        >
                            <span className="font-mono text-sm font-semibold text-ember-text">
                                {String(i + 1).padStart(2, '0')}
                            </span>
                            <div>
                                <h3 className="font-heading text-lg font-semibold">
                                    {step.title}
                                </h3>
                                <p className="mt-1.5 text-sm text-muted-foreground">
                                    {step.body}
                                </p>
                            </div>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}
