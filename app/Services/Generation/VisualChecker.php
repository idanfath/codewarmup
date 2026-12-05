<?php

namespace App\Services\Generation;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Checks ```array, ```grid, ```bars and ```svg blocks with the same parser
 * the browser draws them with (a small Node script), so a picture that
 * cannot be drawn is caught at validation.
 */
class VisualChecker
{
    /**
     * @param  list<array{kind: string, source: string}>  $visuals
     * @return list<string|null>|null null per block that can be drawn, else why not; null when the check cannot run
     */
    public function check(array $visuals): ?array
    {
        if ($visuals === []) {
            return [];
        }

        $result = Process::timeout(30)
            ->path(base_path())
            ->input(json_encode($visuals))
            ->run([config('ai.generation.node_binary'), 'resources/js/server/visual-check.mjs']);

        $errors = $result->successful() ? json_decode($result->output(), true) : null;

        if (! is_array($errors) || count($errors) !== count($visuals)) {
            report(new RuntimeException('Visual check could not run: '.trim($result->errorOutput())));

            return null;
        }

        return $errors;
    }
}
