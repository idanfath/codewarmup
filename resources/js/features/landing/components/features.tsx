import type { ReactNode } from 'react';

import { TestChip } from '@/components/brand/test-chip';
import { cn } from '@/lib/utils';

import { sections } from '../config';

function RunnerSample() {
    const failed = new Set([4, 7]);

    return (
        <div
            className="flex flex-wrap gap-1.5"
            aria-label="Contoh hasil 8 test case"
        >
            {Array.from({ length: 8 }, (_, i) => (
                <TestChip
                    key={i}
                    index={i + 1}
                    status={failed.has(i + 1) ? 'failed' : 'passed'}
                />
            ))}
        </div>
    );
}

function DiagramSample() {
    const nodes = ['3', '7', '9'];

    return (
        <div
            className="flex items-center gap-1.5 font-mono text-sm"
            aria-label="Contoh diagram linked list 3, 7, 9"
        >
            {nodes.map((n) => (
                <span key={n} className="flex items-center gap-1.5">
                    <span
                        className={cn(
                            'grid size-9 place-items-center rounded-md border font-semibold',
                            n === '7'
                                ? 'border-ember bg-ember/10 text-ember-text'
                                : 'bg-card',
                        )}
                    >
                        {n}
                    </span>
                    <span aria-hidden="true" className="text-muted-foreground">
                        →
                    </span>
                </span>
            ))}
            <span className="text-xs text-muted-foreground">null</span>
        </div>
    );
}

function ReviewSample() {
    return (
        <pre className="rounded-md bg-editor px-3 py-2.5 font-mono text-xs leading-relaxed text-code-text">
            <code className="grid">
                <span>
                    {'    '}
                    <span className="text-syntax-keyword">if</span> cur.val ==
                    x:
                </span>
                <span className="-mx-1.5 rounded-sm bg-ember/25 px-1.5">
                    {'        '}prev.next = cur.next
                </span>
            </code>
        </pre>
    );
}

const features: { title: string; body: string; sample: ReactNode }[] = [
    {
        title: 'Runner sandbox',
        body: 'Kode dijalankan sungguhan di tiap test case, dengan batas waktu dan memori.',
        sample: <RunnerSample />,
    },
    {
        title: 'Diagram otomatis',
        body: 'Linked list, tree, atau graph digambar langsung di soal dan pembahasan.',
        sample: <DiagramSample />,
    },
    {
        title: 'Review yang tahu prosesmu',
        body: 'AI membaca tiap submit dan hint yang kamu buka, lalu menunjuk baris yang perlu diubah.',
        sample: <ReviewSample />,
    },
];

export function Features() {
    return (
        <section
            id={sections.features}
            aria-labelledby="fitur-title"
            className="scroll-mt-20 border-t bg-card"
        >
            <div className="mx-auto max-w-7xl px-5 py-14 lg:px-12 lg:py-24">
                <div className="grid gap-4 lg:grid-cols-[1fr_minmax(0,420px)] lg:items-end lg:gap-16">
                    <div>
                        <h2
                            id="fitur-title"
                            className="font-heading text-3xl font-bold tracking-tight text-balance lg:text-[2.75rem] lg:leading-[1.1]"
                        >
                            Soalnya dibuat AI. Nilainya tidak.
                        </h2>
                    </div>
                    <p className="text-muted-foreground">
                        Kode kamu benar-benar dijalankan. AI cuma menyusun soal
                        dan menjelaskan, keputusan lolos atau tidak tetap di
                        runner.
                    </p>
                </div>

                <ul className="mt-10 grid divide-y border-y md:grid-cols-3 md:divide-x md:divide-y-0 lg:mt-14">
                    {features.map((f) => (
                        <li
                            key={f.title}
                            className="flex flex-col gap-5 py-8 md:px-8 md:first:pl-0 md:last:pr-0"
                        >
                            <div className="flex min-h-20 items-center">
                                {f.sample}
                            </div>
                            <div>
                                <h3 className="font-heading text-lg font-semibold">
                                    {f.title}
                                </h3>
                                <p className="mt-1.5 text-sm text-muted-foreground">
                                    {f.body}
                                </p>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
