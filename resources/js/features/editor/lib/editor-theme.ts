import { HighlightStyle, syntaxHighlighting } from '@codemirror/language';
import { EditorView } from '@codemirror/view';
import { tags as t } from '@lezer/highlight';

/**
 * The editor stays dark in both themes (docs/brand.md), so it reads the
 * editor and syntax tokens from app.css instead of the light/dark palette.
 */
const theme = EditorView.theme(
    {
        '&': {
            color: 'var(--code-text)',
            backgroundColor: 'var(--editor)',
            height: '100%',
        },
        '.cm-scroller': {
            fontFamily: 'var(--font-mono), ui-monospace, monospace',
            lineHeight: '1.65',
            scrollbarWidth: 'thin',
            scrollbarColor:
                'color-mix(in oklab, var(--code-text) 25%, transparent) transparent',
        },
        '.cm-content': { caretColor: 'var(--ember)', padding: '12px 0' },
        '.cm-cursor, .cm-dropCursor': {
            borderLeftColor: 'var(--ember)',
            borderLeftWidth: '2px',
        },
        '&.cm-focused': { outline: 'none' },
        '&.cm-focused > .cm-scroller > .cm-selectionLayer .cm-selectionBackground, .cm-selectionBackground, ::selection':
            {
                backgroundColor:
                    'color-mix(in oklab, var(--ember) 30%, transparent)',
            },
        '.cm-activeLine': {
            backgroundColor:
                'color-mix(in oklab, var(--cream) 4%, transparent)',
        },
        '.cm-gutters': {
            backgroundColor: 'var(--editor)',
            color: 'var(--syntax-comment)',
            border: 'none',
            paddingLeft: '8px',
        },
        '.cm-activeLineGutter': {
            backgroundColor: 'transparent',
            color: 'var(--code-text)',
        },
        '.cm-lineNumbers .cm-gutterElement': {
            padding: '0 12px 0 4px',
            minWidth: '28px',
        },
        '.cm-matchingBracket, .cm-nonmatchingBracket': {
            backgroundColor:
                'color-mix(in oklab, var(--ember) 22%, transparent)',
            outline: 'none',
        },
    },
    { dark: true },
);

const highlight = HighlightStyle.define([
    {
        tag: [
            t.keyword,
            t.controlKeyword,
            t.operatorKeyword,
            t.moduleKeyword,
            t.definitionKeyword,
            t.modifier,
        ],
        color: 'var(--syntax-keyword)',
    },
    {
        tag: [
            t.function(t.variableName),
            t.function(t.propertyName),
            t.standard(t.variableName),
            t.typeName,
            t.className,
            t.bool,
            t.null,
            t.self,
        ],
        color: 'var(--syntax-builtin)',
    },
    { tag: [t.number, t.atom], color: 'var(--syntax-builtin)' },
    {
        tag: [t.string, t.special(t.string), t.character],
        color: 'var(--syntax-string)',
    },
    {
        tag: [t.comment, t.lineComment, t.blockComment],
        color: 'var(--syntax-comment)',
        fontStyle: 'italic',
    },
    { tag: [t.processingInstruction, t.meta], color: 'var(--syntax-keyword)' },
    { tag: t.invalid, color: 'var(--destructive)' },
]);

export const editorTheme = [theme, syntaxHighlighting(highlight)];
