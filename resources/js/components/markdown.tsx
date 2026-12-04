import { lazy, Suspense } from 'react';
import type { ComponentProps } from 'react';
import 'katex/dist/katex.min.css';
import ReactMarkdown from 'react-markdown';
import type { Components } from 'react-markdown';
import rehypeKatex from 'rehype-katex';
import remarkGfm from 'remark-gfm';
import remarkMath from 'remark-math';

import { cn } from '@/lib/utils';

// Mermaid is large, so it only loads on pages whose text has a diagram.
const MermaidDiagram = lazy(() => import('./mermaid-diagram'));

const components: Components = {
    h1: (props) => (
        <h2 className="mt-5 font-heading text-lg font-bold" {...props} />
    ),
    h2: (props) => (
        <h3 className="mt-5 font-heading text-base font-bold" {...props} />
    ),
    h3: (props) => <h4 className="mt-4 text-sm font-bold" {...props} />,
    p: (props) => <p className="mt-2 leading-relaxed" {...props} />,
    ul: (props) => <ul className="mt-2 list-disc space-y-1 pl-5" {...props} />,
    ol: (props) => (
        <ol className="mt-2 list-decimal space-y-1 pl-5" {...props} />
    ),
    a: (props) => (
        <a
            className="font-semibold text-ember-text underline-offset-2 hover:underline"
            target="_blank"
            rel="noreferrer"
            {...props}
        />
    ),
    blockquote: (props) => (
        <blockquote
            className="mt-3 border-l-2 border-primary pl-3 text-muted-foreground"
            {...props}
        />
    ),
    table: (props) => (
        <div className="mt-3 overflow-x-auto">
            <table className="w-full border-collapse text-sm" {...props} />
        </div>
    ),
    th: (props) => (
        <th
            className="border-b px-3 py-1.5 text-left font-semibold"
            {...props}
        />
    ),
    td: (props) => <td className="border-b px-3 py-1.5" {...props} />,
    pre: ({ children }) => <>{children}</>,
    code: ({ className, children, ...props }) => {
        const language = /language-(\w+)/.exec(className ?? '')?.[1];
        const text = String(children ?? '');

        if (language === 'mermaid') {
            return (
                <Suspense fallback={null}>
                    <MermaidDiagram chart={text} />
                </Suspense>
            );
        }

        // Fenced blocks end with a newline; inline code never does.
        if (language || text.includes('\n')) {
            return (
                <pre className="mt-3 overflow-x-auto rounded-md border bg-muted/40 px-3 py-2.5 font-mono text-[13px] leading-relaxed">
                    <code {...props}>{text.replace(/\n$/, '')}</code>
                </pre>
            );
        }

        return (
            <code
                className="rounded-sm bg-muted px-1 py-0.5 font-mono text-[0.9em]"
                {...props}
            >
                {children}
            </code>
        );
    },
};

/**
 * Problem text and editorials (Markdown + GFM tables, $math$ via KaTeX,
 * Mermaid blocks). Raw HTML is not rendered, so AI-written text cannot
 * inject markup; KaTeX output is generated, not taken from the text.
 */
export function Markdown({
    children,
    className,
}: {
    children: string;
    className?: string;
} & Omit<ComponentProps<'div'>, 'children'>) {
    return (
        <div className={cn('text-sm [&>*:first-child]:mt-0', className)}>
            <ReactMarkdown
                remarkPlugins={[remarkGfm, remarkMath]}
                rehypePlugins={[rehypeKatex]}
                components={components}
            >
                {children}
            </ReactMarkdown>
        </div>
    );
}
