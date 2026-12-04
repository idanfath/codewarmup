import { EditorSelection } from '@codemirror/state';
import type { EditorView } from '@codemirror/view';

import { cn } from '@/lib/utils';

/** Pairs insert both halves and put the cursor between them. */
const KEYS: { label: string; insert: string; caretBack?: number }[] = [
    { label: 'Tab', insert: 'TAB' },
    { label: '( )', insert: '()', caretBack: 1 },
    { label: '[ ]', insert: '[]', caretBack: 1 },
    { label: '{ }', insert: '{}', caretBack: 1 },
    { label: ':', insert: ':' },
    { label: ';', insert: ';' },
    { label: '=', insert: '=' },
    { label: '" "', insert: '""', caretBack: 1 },
    { label: "' '", insert: "''", caretBack: 1 },
    { label: '<', insert: '<' },
    { label: '>', insert: '>' },
    { label: '+', insert: '+' },
    { label: '-', insert: '-' },
    { label: '*', insert: '*' },
    { label: '/', insert: '/' },
    { label: '%', insert: '%' },
    { label: '!', insert: '!' },
    { label: '&', insert: '&' },
    { label: '|', insert: '|' },
    { label: '#', insert: '#' },
];

/**
 * Symbols that are slow to reach on a phone keyboard (Figma M2). Buttons
 * don't take focus, so the keyboard stays open while tapping them.
 */
export function SymbolBar({
    view,
    indent,
    className,
}: {
    view: EditorView | null;
    indent: string;
    className?: string;
}) {
    const press = (key: (typeof KEYS)[number]) => {
        if (!view) {
            return;
        }

        const text = key.insert === 'TAB' ? indent : key.insert;

        view.dispatch(
            view.state.changeByRange((range) => ({
                changes: { from: range.from, to: range.to, insert: text },
                range: EditorSelection.cursor(
                    range.from + text.length - (key.caretBack ?? 0),
                ),
            })),
        );
        view.focus();
    };

    return (
        <div
            role="toolbar"
            aria-label="Simbol"
            className={cn(
                'flex [scrollbar-width:none] gap-1.5 overflow-x-auto border-t border-white/10 bg-editor px-2 py-1.5',
                className,
            )}
        >
            {KEYS.map((key) => (
                <button
                    key={key.label}
                    type="button"
                    tabIndex={-1}
                    onPointerDown={(event) => event.preventDefault()}
                    onClick={() => press(key)}
                    className="h-9 min-w-10 shrink-0 rounded-md border border-white/10 bg-white/5 px-2.5 font-mono text-sm text-[var(--code-text)] active:bg-white/15"
                >
                    {key.label}
                </button>
            ))}
        </div>
    );
}
