import { lazy, Suspense, useMemo } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import 'katex/dist/katex.min.css';
import ReactMarkdown from 'react-markdown';
import type { Components, ExtraProps } from 'react-markdown';
import rehypeKatex from 'rehype-katex';
import remarkGfm from 'remark-gfm';
import remarkMath from 'remark-math';

import { cn } from '@/lib/utils';
import { isVisualKind } from '@/lib/visuals';

function DefaultLink(props: ComponentProps<'a'> & ExtraProps) {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    const { node, ...rest } = props;

    return (
        <a
            className="font-semibold text-ember-text underline-offset-2 hover:underline"
            target="_blank"
            rel="noreferrer"
            {...rest}
        />
    );
}

// Mermaid is large, so it only loads on pages whose text has a diagram.
const MermaidDiagram = lazy(() => import('./mermaid-diagram'));
// The highlighter (CodeMirror parsers) only loads where text has code.
const CodeBlock = lazy(() => import('./code-block'));
const VisualFigure = lazy(() =>
    import('./visual-figure').then((module) => ({
        default: module.VisualFigure,
    })),
);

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
    a: (props) => <DefaultLink {...props} />,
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

        if (isVisualKind(language)) {
            return (
                <Suspense fallback={null}>
                    <VisualFigure kind={language} source={text} />
                </Suspense>
            );
        }

        // Fenced blocks end with a newline; inline code never does.
        if (language || text.includes('\n')) {
            const fallback = (
                <pre className="mt-3 overflow-x-auto rounded-lg bg-ink px-3 py-3 font-mono text-[13px] leading-relaxed text-cream">
                    {text.replace(/\n$/, '')}
                </pre>
            );

            return (
                <Suspense fallback={fallback}>
                    <CodeBlock
                        code={text}
                        language={language}
                        className="mt-3 scrollbar-subtle overflow-x-auto rounded-lg bg-ink py-3 font-mono text-[13px] leading-relaxed text-cream"
                    />
                </Suspense>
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
    renderLink,
}: {
    children: string;
    className?: string;
    /** Renders a link itself instead of the default; null keeps the default. */
    renderLink?: (href: string | undefined, label: ReactNode) => ReactNode;
} & Omit<ComponentProps<'div'>, 'children'>) {
    const merged = useMemo<Components>(
        () =>
            renderLink
                ? {
                      ...components,
                      a: (props) =>
                          renderLink(props.href, props.children) ?? (
                              <DefaultLink {...props} />
                          ),
                  }
                : components,
        [renderLink],
    );

    return (
        <div className={cn('text-sm [&>*:first-child]:mt-0', className)}>
            <ReactMarkdown
                remarkPlugins={[remarkGfm, remarkMath]}
                rehypePlugins={[rehypeKatex]}
                components={merged}
            >
                {children}
            </ReactMarkdown>
        </div>
    );
}
