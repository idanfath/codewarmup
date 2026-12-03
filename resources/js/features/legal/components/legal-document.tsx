import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    FileText,
    Mail,
} from 'lucide-react';
import { useEffect, useState } from 'react';

import { Logo } from '@/components/brand/logo';
import { Container } from '@/components/layout/container';
import { cn } from '@/lib/utils';
import { home } from '@/routes';

import { appName, legalContactEmail } from '../config';
import type { LegalBlock, LegalDocumentContent, LegalSection } from '../types';

interface LegalDocumentProps {
    content: LegalDocumentContent;
    /** The other legal document, linked in the top bar and at the end. */
    related: { title: string; href: string };
}

const dateFormatter = new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' });

function formatDate(isoDate: string): string {
    return dateFormatter.format(new Date(`${isoDate}T00:00:00`));
}

function useActiveSection(sections: LegalSection[]): string | undefined {
    const [activeId, setActiveId] = useState(sections[0]?.id);

    useEffect(() => {
        const elements = sections
            .map((section) => document.getElementById(section.id))
            .filter((element): element is HTMLElement => element !== null);

        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries.find((entry) => entry.isIntersecting);

                if (visible) {
                    setActiveId(visible.target.id);
                }
            },
            { rootMargin: '-15% 0px -70% 0px' },
        );

        elements.forEach((element) => observer.observe(element));

        return () => observer.disconnect();
    }, [sections]);

    return activeId;
}

function Block({ block }: { block: LegalBlock }) {
    if (typeof block === 'string') {
        return <p>{block}</p>;
    }

    return (
        <ul className="list-disc space-y-2 pl-5 marker:text-muted-foreground">
            {block.list.map((item) => (
                <li key={item}>{item}</li>
            ))}
        </ul>
    );
}

function TableOfContents({
    content,
    activeId,
}: {
    content: LegalDocumentContent;
    activeId?: string;
}) {
    return (
        <ol className="space-y-1 text-sm">
            {content.sections.map((section, index) => (
                <li key={section.id}>
                    <a
                        href={`#${section.id}`}
                        aria-current={
                            activeId === section.id ? 'location' : undefined
                        }
                        className={cn(
                            'flex gap-3 rounded-md px-3 py-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                            activeId === section.id &&
                                'bg-accent font-medium text-accent-foreground hover:bg-accent hover:text-accent-foreground',
                        )}
                    >
                        <span className="tabular-nums opacity-60">
                            {String(index + 1).padStart(2, '0')}
                        </span>
                        <span>{section.title}</span>
                    </a>
                </li>
            ))}
        </ol>
    );
}

export function LegalDocument({ content, related }: LegalDocumentProps) {
    const activeId = useActiveSection(content.sections);

    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <Head title={content.title}>
                <meta
                    head-key="description"
                    name="description"
                    content={content.summary}
                />
            </Head>

            <header className="sticky top-0 z-20 border-b bg-background/85 backdrop-blur">
                <Container
                    size="lg"
                    className="flex h-16 items-center justify-between gap-4"
                >
                    <Logo size="small" />
                    <nav className="flex items-center gap-1 text-sm">
                        <Link
                            href={related.href}
                            className="hidden rounded-md px-3 py-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground sm:inline-flex"
                        >
                            {related.title}
                        </Link>
                        <Link
                            href={home.url()}
                            className="inline-flex items-center gap-1.5 rounded-md px-3 py-2 font-medium transition-colors hover:bg-muted"
                        >
                            <ArrowLeft className="size-4" aria-hidden="true" />
                            Beranda
                        </Link>
                    </nav>
                </Container>
            </header>

            <main className="flex-1">
                <section className="border-b bg-muted/40">
                    <Container size="lg" className="py-12 sm:py-16">
                        <p className="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-muted-foreground uppercase">
                            <FileText className="size-4" aria-hidden="true" />
                            Dokumen legal
                        </p>
                        <h1 className="mt-4 font-heading text-3xl font-bold tracking-tight sm:text-4xl">
                            {content.title}
                        </h1>
                        <p className="mt-4 max-w-2xl leading-7 text-muted-foreground">
                            {content.summary}
                        </p>
                        <p className="mt-6 inline-flex items-center gap-2 text-sm text-muted-foreground">
                            <CalendarDays
                                className="size-4"
                                aria-hidden="true"
                            />
                            Terakhir diperbarui{' '}
                            <time
                                dateTime={content.updatedAt}
                                className="font-medium text-foreground"
                            >
                                {formatDate(content.updatedAt)}
                            </time>
                        </p>
                        {content.draft && (
                            <p className="mt-6 max-w-2xl rounded-lg border border-dashed bg-background px-4 py-3 text-sm text-muted-foreground">
                                <span className="font-semibold text-foreground">
                                    Draf.
                                </span>{' '}
                                Isi dokumen ini masih berupa templat dan akan
                                diperbarui sebelum {appName} dirilis.
                            </p>
                        )}
                    </Container>
                </section>

                <Container
                    size="lg"
                    className="grid gap-10 py-10 sm:py-14 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-16"
                >
                    <aside className="lg:sticky lg:top-24 lg:self-start">
                        <details className="group rounded-lg border lg:hidden">
                            <summary className="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-medium">
                                Daftar isi
                                <ArrowRight
                                    className="size-4 transition-transform group-open:rotate-90"
                                    aria-hidden="true"
                                />
                            </summary>
                            <div className="border-t p-2">
                                <TableOfContents
                                    content={content}
                                    activeId={activeId}
                                />
                            </div>
                        </details>
                        <nav
                            aria-label="Daftar isi"
                            className="hidden lg:block"
                        >
                            <p className="mb-3 px-3 text-xs font-semibold tracking-[0.12em] text-muted-foreground uppercase">
                                Daftar isi
                            </p>
                            <TableOfContents
                                content={content}
                                activeId={activeId}
                            />
                        </nav>
                    </aside>

                    <article className="max-w-3xl">
                        {content.sections.map((section, index) => (
                            <section
                                key={section.id}
                                id={section.id}
                                className="scroll-mt-24 border-t py-8 first:border-t-0 first:pt-0"
                            >
                                <h2 className="flex items-baseline gap-3 font-heading text-xl font-semibold tracking-tight">
                                    <span className="text-sm font-medium text-muted-foreground tabular-nums">
                                        {String(index + 1).padStart(2, '0')}
                                    </span>
                                    {section.title}
                                </h2>
                                <div className="mt-4 space-y-4 leading-7 text-foreground/85">
                                    {section.content.map(
                                        (block, blockIndex) => (
                                            <Block
                                                key={blockIndex}
                                                block={block}
                                            />
                                        ),
                                    )}
                                </div>
                            </section>
                        ))}

                        <div className="mt-6 flex flex-col gap-4 rounded-xl border bg-card p-6 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="font-semibold">Ada pertanyaan?</p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Hubungi kami dan kami akan membalas
                                    secepatnya.
                                </p>
                            </div>
                            <a
                                href={`mailto:${legalContactEmail}`}
                                className="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary-hover"
                            >
                                <Mail className="size-4" aria-hidden="true" />
                                {legalContactEmail}
                            </a>
                        </div>

                        <Link
                            href={related.href}
                            className="mt-4 flex items-center justify-between rounded-xl border p-6 transition-colors hover:bg-muted"
                        >
                            <span>
                                <span className="block text-xs text-muted-foreground">
                                    Baca juga
                                </span>
                                <span className="mt-1 block font-semibold">
                                    {related.title}
                                </span>
                            </span>
                            <ArrowRight className="size-5" aria-hidden="true" />
                        </Link>
                    </article>
                </Container>
            </main>

            <footer className="border-t">
                <Container
                    size="lg"
                    className="py-6 text-xs text-muted-foreground"
                >
                    &copy; {new Date().getFullYear()} {appName}
                </Container>
            </footer>
        </div>
    );
}
