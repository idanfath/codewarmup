// Syntax check for Mermaid diagrams written by the problem generator.
// Reads a JSON list of diagram sources on stdin and prints a JSON list with
// null for each diagram that parses, or the first line of the parse error.
import process from 'node:process';

import mermaid from 'mermaid';

let input = '';

for await (const chunk of process.stdin) {
    input += chunk;
}

const results = [];

for (const chart of JSON.parse(input)) {
    try {
        await mermaid.parse(chart);
        results.push(null);
    } catch (error) {
        // "Parse error on line N:" plus the "Expecting ..." line; the ASCII pointer is dropped.
        const lines = String(error?.message ?? error).split('\n');
        const expecting = lines.find((line) => line.startsWith('Expecting'));

        results.push([lines[0], expecting].filter(Boolean).join(' ').trim());
    }
}

process.stdout.write(JSON.stringify(results));
