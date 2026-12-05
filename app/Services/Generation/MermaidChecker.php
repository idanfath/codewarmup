<?php

namespace App\Services\Generation;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Parses Mermaid diagrams with the same library the browser renders them
 * with (a small Node script), so a broken diagram is caught at validation.
 */
class MermaidChecker
{
    /**
     * @param  list<string>  $charts
     * @return list<string|null>|null null per diagram that parses, else its parse error; null when the check cannot run
     */
    public function check(array $charts): ?array
    {
        if ($charts === []) {
            return [];
        }

        $result = Process::timeout(30)
            ->path(base_path())
            ->input(json_encode($charts))
            ->run([config('ai.generation.node_binary'), 'resources/js/server/mermaid-check.mjs']);

        $errors = $result->successful() ? json_decode($result->output(), true) : null;

        if (! is_array($errors) || count($errors) !== count($charts)) {
            report(new RuntimeException('Mermaid check could not run: '.trim($result->errorOutput())));

            return null;
        }

        return $errors;
    }
}
