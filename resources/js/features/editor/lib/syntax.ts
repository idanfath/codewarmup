import { HighlightStyle } from '@codemirror/language';
import { tags as t, tagHighlighter } from '@lezer/highlight';
import type { Tag } from '@lezer/highlight';

/**
 * Token colours shared by the editor and read-only code blocks. Each
 * group names its app.css variable and the matching Tailwind class.
 */
const groups: {
    tag: Tag[];
    color: string;
    className: string;
    italic?: boolean;
}[] = [
    {
        tag: [
            t.keyword,
            t.controlKeyword,
            t.operatorKeyword,
            t.moduleKeyword,
            t.definitionKeyword,
            t.modifier,
            t.processingInstruction,
            t.meta,
        ],
        color: 'var(--syntax-keyword)',
        className: 'text-syntax-keyword',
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
            t.number,
            t.atom,
        ],
        color: 'var(--syntax-builtin)',
        className: 'text-syntax-builtin',
    },
    {
        tag: [t.string, t.special(t.string), t.character],
        color: 'var(--syntax-string)',
        className: 'text-syntax-string',
    },
    {
        tag: [t.comment, t.lineComment, t.blockComment],
        color: 'var(--syntax-comment)',
        className: 'text-syntax-comment italic',
        italic: true,
    },
    {
        tag: [t.invalid],
        color: 'var(--destructive)',
        className: 'text-destructive',
    },
];

/** For the CodeMirror editor. */
export const syntaxHighlightStyle = HighlightStyle.define(
    groups.map(({ tag, color, italic }) => ({
        tag,
        color,
        ...(italic ? { fontStyle: 'italic' } : {}),
    })),
);

/** For static code: tokens get Tailwind classes instead of editor styles. */
export const syntaxClassHighlighter = tagHighlighter(
    groups.map(({ tag, className }) => ({ tag, class: className })),
);
