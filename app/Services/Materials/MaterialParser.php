<?php

namespace App\Services\Materials;

/**
 * Turns an uploaded PDF or photo into text per page (SRS 6.2). The app only
 * talks to this interface, so the service behind it (LlamaParse today) can be
 * swapped in config('ai.parser.driver').
 */
interface MaterialParser
{
    /**
     * @return list<array{page: int, markdown: string}> pages in order, numbered from 1
     *
     * @throws MaterialParseFailed
     */
    public function parse(string $path, string $mimeType, string $fileName): array;
}
