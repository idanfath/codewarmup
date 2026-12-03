/**
 * A block of text inside a legal section.
 * - a string is one paragraph
 * - `{ list: [...] }` is a bulleted list
 */
export type LegalBlock = string | { list: string[] };

export interface LegalSection {
    /** Anchor id, used in the URL (#id) and the table of contents. */
    id: string;
    title: string;
    content: LegalBlock[];
}

export interface LegalDocumentContent {
    title: string;
    /** One or two sentences shown under the title. */
    summary: string;
    /** ISO date (YYYY-MM-DD) of the last change. */
    updatedAt: string;
    /** Shows a "draft" notice while the text is still a template. */
    draft?: boolean;
    sections: LegalSection[];
}
