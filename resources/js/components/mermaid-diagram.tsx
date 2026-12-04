import { TriangleAlert } from 'lucide-react';
import mermaid from 'mermaid';
import { useEffect, useId, useState } from 'react';

function useDarkClass(): boolean {
    const [dark, setDark] = useState(
        () =>
            typeof document !== 'undefined' &&
            document.documentElement.classList.contains('dark'),
    );

    useEffect(() => {
        const root = document.documentElement;
        const observer = new MutationObserver(() =>
            setDark(root.classList.contains('dark')),
        );
        observer.observe(root, {
            attributes: true,
            attributeFilter: ['class'],
        });

        return () => observer.disconnect();
    }, []);

    return dark;
}

/** Shown in place of a diagram Mermaid cannot parse, so the page still makes sense (SRS NF-04). */
function DiagramError({ chart }: { chart: string }) {
    return (
        <div className="mt-3 flex flex-col gap-2 rounded-md border border-dashed bg-muted/40 px-3 py-2.5 text-sm">
            <p className="flex items-center gap-2 text-muted-foreground">
                <TriangleAlert className="size-4 shrink-0" aria-hidden="true" />
                Diagram ini tidak bisa ditampilkan. Penjelasan lainnya tetap
                berlaku.
            </p>
            <details className="text-xs text-muted-foreground">
                <summary className="cursor-pointer font-semibold">
                    Lihat teks diagram
                </summary>
                <pre className="mt-2 overflow-x-auto font-mono leading-relaxed">
                    {chart.trim()}
                </pre>
            </details>
        </div>
    );
}

/**
 * One Mermaid block. A diagram that fails to parse shows a short notice
 * instead of breaking the page (SRS NF-04).
 */
export default function MermaidDiagram({ chart }: { chart: string }) {
    const id = `mermaid-${useId().replace(/[^a-zA-Z0-9-]/g, '')}`;
    const dark = useDarkClass();
    const [svg, setSvg] = useState<string | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let cancelled = false;

        mermaid.initialize({
            startOnLoad: false,
            securityLevel: 'strict',
            theme: dark ? 'dark' : 'neutral',
            fontFamily: 'inherit',
            // Without this a parse error leaves Mermaid's own error graphic
            // ("Syntax error in text") appended to <body>.
            suppressErrorRendering: true,
        });

        mermaid
            .render(id, chart)
            .then(({ svg: rendered }) => {
                if (!cancelled) {
                    setSvg(rendered);
                    setFailed(false);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setSvg(null);
                    setFailed(true);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [chart, id, dark]);

    if (failed) {
        return <DiagramError chart={chart} />;
    }

    if (!svg) {
        return null;
    }

    return (
        <div
            className="mt-3 flex justify-center overflow-x-auto rounded-md border bg-card p-3 [&_svg]:h-auto [&_svg]:max-w-full"
            // Rendered by Mermaid with securityLevel 'strict' (no scripts or links).
            dangerouslySetInnerHTML={{ __html: svg }}
        />
    );
}
