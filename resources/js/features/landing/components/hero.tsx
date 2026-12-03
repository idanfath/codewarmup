import { Link, usePage } from '@inertiajs/react';

import { BrandFlame } from '@/components/brand/brand-flame';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { register } from '@/routes';
import app from '@/routes/app';
import type { Auth } from '@/types/auth';

import { sections } from '../config';

type Token = [text: string, kind?: 'kw'];

/** The sample solution, pre-tokenised. `mobile` lines stay on small screens. */
const codeLines: { tokens: Token[]; indent: number; mobile?: boolean }[] = [
    { indent: 0, tokens: [['def', 'kw'], [' hapus(head, x):']] },
    { indent: 1, tokens: [['dummy = Node(0, head)']] },
    { indent: 1, tokens: [['prev, cur = dummy, head']] },
    { indent: 1, mobile: true, tokens: [['while', 'kw'], [' cur:']] },
    { indent: 2, mobile: true, tokens: [['if', 'kw'], [' cur.val == x:']] },
    { indent: 3, mobile: true, tokens: [['prev.next = cur.next']] },
    { indent: 2, mobile: true, tokens: [['else', 'kw'], [':']] },
    { indent: 3, mobile: true, tokens: [['prev = cur']] },
    { indent: 2, tokens: [['cur = cur.next']] },
    { indent: 1, tokens: [['return', 'kw'], [' dummy.next']] },
];

const highlightedLine = 5;

function CodeCard() {
    return (
        <figure
            aria-label="Contoh kode jawaban hapus_node.py"
            className="overflow-hidden rounded-3xl bg-editor text-code-text shadow-xl shadow-ink/10 dark:border"
        >
            <figcaption className="border-b border-cream/10 px-5 py-4 font-mono text-xs text-code-text/80 md:px-6">
                hapus_node.py
            </figcaption>
            <pre className="overflow-x-auto px-3 py-3 font-mono text-[13px] leading-[1.6] md:px-4 md:py-5">
                <code className="grid">
                    {codeLines.map((line, i) => (
                        <span
                            key={i}
                            className={cn(
                                'items-center gap-4 rounded-sm px-2',
                                line.mobile ? 'flex' : 'hidden md:flex',
                                i === highlightedLine && 'bg-ember/25',
                            )}
                        >
                            <span
                                aria-hidden="true"
                                className="hidden w-4 shrink-0 text-right text-syntax-comment select-none md:inline"
                            >
                                {i + 1}
                            </span>
                            <span
                                style={{ paddingLeft: `${line.indent * 4}ch` }}
                            >
                                {line.tokens.map(([text, kind], j) => (
                                    <span
                                        key={j}
                                        className={
                                            kind === 'kw'
                                                ? 'text-syntax-keyword'
                                                : undefined
                                        }
                                    >
                                        {text}
                                    </span>
                                ))}
                            </span>
                        </span>
                    ))}
                </code>
            </pre>
        </figure>
    );
}

function ReviewCard() {
    return (
        <div className="w-72 rounded-xl border bg-card p-4 shadow-lg shadow-ink/5">
            <p className="mb-2 flex items-center gap-2 font-mono text-xs tracking-wider text-ember-text uppercase">
                <BrandFlame className="size-3.5" />
                Review AI
            </p>
            <p className="text-sm text-foreground">
                Edge case list kosong udah kamu tangkap di submit ke-2. Tinggal
                hemat memori: hapus langsung di tempat.
            </p>
        </div>
    );
}

function ScoreCard({ className }: { className?: string }) {
    return (
        <div
            className={cn(
                'flex items-center gap-4 rounded-xl border bg-card p-4 shadow-lg shadow-ink/5 md:flex-col md:items-start md:gap-2',
                className,
            )}
        >
            <div className="hidden items-center gap-3 md:flex">
                <span className="rounded-full bg-success-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-success uppercase">
                    8/8 lolos
                </span>
                <span className="font-mono text-xs text-muted-foreground uppercase">
                    42 ms
                </span>
            </div>
            <p className="flex items-baseline gap-1">
                <span className="font-heading text-4xl font-bold tracking-tight">
                    92
                </span>
                <span className="font-mono text-sm text-muted-foreground">
                    /100
                </span>
                <span className="ml-2 hidden text-sm text-muted-foreground md:inline">
                    skor attempt 1
                </span>
            </p>
            <p className="text-sm md:hidden">
                <span className="block font-semibold text-success">
                    8 dari 8 test lolos
                </span>
                <span className="text-muted-foreground">skor attempt 1</span>
            </p>
        </div>
    );
}

export function Hero() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const startHref = auth?.user ? app.dashboard.url() : register.url();

    return (
        <section className="relative overflow-hidden bg-background">
            <div
                aria-hidden="true"
                className="absolute inset-y-0 right-0 hidden w-1/2 dot-grid [--dot-alpha:30%] [--dot-color:var(--muted-foreground)] lg:block"
            />
            <div className="relative mx-auto grid max-w-7xl gap-10 px-5 pt-8 pb-12 lg:grid-cols-[1fr_minmax(0,500px)] lg:items-center lg:gap-16 lg:px-12 lg:py-28">
                <div className="flex flex-col gap-6 lg:gap-8">
                    <h1 className="font-heading text-[2.5rem] leading-[1.05] font-bold tracking-tight text-balance md:text-6xl lg:text-[4rem]">
                        Pemanasan coding dari{' '}
                        <span className="text-ember">materi kuliahmu</span>{' '}
                        sendiri.
                    </h1>
                    <p className="max-w-xl text-lg text-muted-foreground">
                        Upload modul atau foto soal, atau cukup ceritakan
                        topiknya. CodeWarmup menyusun soal, menjalankan kodemu
                        di sandbox, lalu membahas tiap percobaanmu baris demi
                        baris.
                    </p>
                    <div className="flex flex-col gap-3 sm:flex-row">
                        <Button asChild size="lg">
                            <Link href={startHref}>Mulai pemanasan</Link>
                        </Button>
                        <Button asChild size="lg" variant="outline">
                            <a href={`#${sections.howItWorks}`}>
                                Lihat cara kerja
                            </a>
                        </Button>
                    </div>
                </div>

                <div className="relative lg:pt-10 lg:pb-24">
                    <div className="absolute -top-6 -right-6 z-10 hidden xl:block">
                        <ReviewCard />
                    </div>
                    <CodeCard />
                    <ScoreCard className="relative -mt-4 md:absolute md:bottom-0 md:-left-10 md:mt-0" />
                    <span className="absolute bottom-14 left-44 hidden items-center gap-2 rounded-full bg-ink px-3.5 py-2 font-mono text-xs tracking-wider text-cream uppercase shadow-lg md:inline-flex">
                        <BrandFlame className="size-3.5" />5 hari beruntun
                    </span>
                </div>
            </div>
        </section>
    );
}
