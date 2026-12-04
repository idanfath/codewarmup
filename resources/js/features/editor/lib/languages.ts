import { cpp } from '@codemirror/lang-cpp';
import { go } from '@codemirror/lang-go';
import { java } from '@codemirror/lang-java';
import { javascript } from '@codemirror/lang-javascript';
import { python } from '@codemirror/lang-python';
import { indentUnit } from '@codemirror/language';
import type { Language } from '@codemirror/language';
import type { Extension } from '@codemirror/state';

import type { LanguageId } from '@/components/brand/languages';

/** Syntax support per language; Go indents with tabs like gofmt. */
export function languageExtensions(language: LanguageId): Extension[] {
    switch (language) {
        case 'python':
            return [python(), indentUnit.of('    ')];
        case 'cpp':
        case 'c':
            return [cpp(), indentUnit.of('    ')];
        case 'java':
            return [java(), indentUnit.of('    ')];
        case 'javascript':
            return [javascript(), indentUnit.of('  ')];
        case 'go':
            return [go(), indentUnit.of('\t')];
    }
}

/** The language's parser, for highlighting code outside the editor. */
export function languageParser(language: LanguageId): Language['parser'] {
    switch (language) {
        case 'python':
            return python().language.parser;
        case 'cpp':
        case 'c':
            return cpp().language.parser;
        case 'java':
            return java().language.parser;
        case 'javascript':
            return javascript().language.parser;
        case 'go':
            return go().language.parser;
    }
}
