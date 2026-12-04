import { EditorView } from '@codemirror/view';
import CodeMirror from '@uiw/react-codemirror';
import { useMemo } from 'react';

import type { LanguageId } from '@/components/brand/languages';
import { cn } from '@/lib/utils';

import { editorTheme } from '../lib/editor-theme';
import { languageExtensions } from '../lib/languages';

type CodeEditorProps = {
    value: string;
    onChange: (value: string) => void;
    language: LanguageId;
    fontSize: number;
    /** Ctrl/Cmd + Enter. */
    onRun?: () => void;
    onReady?: (view: EditorView) => void;
    className?: string;
};

/** CodeMirror 6 with the brand's dark editor theme; works with touch keyboards. */
export function CodeEditor({
    value,
    onChange,
    language,
    fontSize,
    onRun,
    onReady,
    className,
}: CodeEditorProps) {
    const extensions = useMemo(
        () => [
            ...languageExtensions(language),
            ...editorTheme,
            EditorView.theme({ '&': { fontSize: `${fontSize}px` } }),
            EditorView.contentAttributes.of({
                'aria-label': 'Editor kode',
                autocapitalize: 'off',
                autocorrect: 'off',
                spellcheck: 'false',
            }),
        ],
        [language, fontSize],
    );

    return (
        // Capture phase: CodeMirror's own Mod-Enter (insert blank line) never sees it.
        <div
            className="h-full"
            onKeyDownCapture={(event) => {
                if (
                    event.key === 'Enter' &&
                    (event.metaKey || event.ctrlKey) &&
                    onRun
                ) {
                    event.preventDefault();
                    event.stopPropagation();
                    onRun();
                }
            }}
        >
            <CodeMirror
                value={value}
                onChange={onChange}
                extensions={extensions}
                theme="none"
                height="100%"
                className={cn('h-full overflow-hidden', className)}
                onCreateEditor={(view) => onReady?.(view)}
                basicSetup={{
                    foldGutter: false,
                    autocompletion: false,
                    highlightActiveLine: true,
                    highlightActiveLineGutter: true,
                    bracketMatching: true,
                    closeBrackets: true,
                    searchKeymap: true,
                }}
            />
        </div>
    );
}
