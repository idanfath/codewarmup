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

/**
 * One Mermaid block. A diagram that fails to parse is hidden without
 * breaking the page (SRS NF-04).
 */
export default function MermaidDiagram({ chart }: { chart: string }) {
    const id = `mermaid-${useId().replace(/[^a-zA-Z0-9-]/g, '')}`;
    const dark = useDarkClass();
    const [svg, setSvg] = useState<string | null>(null);

    useEffect(() => {
        let cancelled = false;

        mermaid.initialize({
            startOnLoad: false,
            securityLevel: 'strict',
            theme: dark ? 'dark' : 'neutral',
            fontFamily: 'inherit',
        });

        mermaid
            .render(id, chart)
            .then(({ svg: rendered }) => !cancelled && setSvg(rendered))
            .catch(() => {
                // Mermaid leaves an error element behind on failure.
                document.getElementById(`d${id}`)?.remove();

                if (!cancelled) {
                    setSvg(null);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [chart, id, dark]);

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
