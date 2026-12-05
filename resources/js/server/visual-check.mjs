// Check for ```array / ```grid / ```bars / ```svg blocks written by the AI.
// Reads a JSON list of {kind, source} on stdin and prints a JSON list with
// null for each block that can be drawn, or why it cannot. Uses the same
// parser the browser draws with (Node runs the TypeScript directly).
import process from 'node:process';

import { checkVisual } from '../lib/visuals.ts';

let input = '';

for await (const chunk of process.stdin) {
    input += chunk;
}

process.stdout.write(
    JSON.stringify(
        JSON.parse(input).map(({ kind, source }) => checkVisual(kind, source)),
    ),
);
