<?php

namespace App\Services\Judging;

/**
 * SRS 6.5: outputs are compared after dropping spaces at the end of each line
 * and blank lines at the end.
 */
final class OutputMatcher
{
    public static function normalize(string $output): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $output);

        return rtrim(implode("\n", array_map(fn (string $line) => rtrim($line, " \t"), $lines)), "\n");
    }

    public static function matches(string $expected, string $actual): bool
    {
        return self::normalize($expected) === self::normalize($actual);
    }
}
