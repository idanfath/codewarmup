<?php

namespace App\Services\Review;

/**
 * Line diff of two short sources (longest common subsequence), printed as
 * hunks with new-file line numbers so the AI can cite them.
 */
class LineDiff
{
    /** Unchanged lines shown around a change. */
    private const CONTEXT = 2;

    /** Above this many line pairs the table gets too big; the whole new file is shown instead. */
    private const MAX_CELLS = 250_000;

    public static function render(string $old, string $new): string
    {
        $before = self::lines($old);
        $after = self::lines($new);

        if (count($before) * count($after) > self::MAX_CELLS) {
            return "(diff too large; whole new version)\n".self::numbered($new);
        }

        $operations = self::operations($before, $after);

        if (! array_filter($operations, fn (array $operation): bool => $operation[0] !== ' ')) {
            return '(no changes)';
        }

        return self::hunks($operations);
    }

    /** Source with right-aligned line numbers, e.g. " 3| x = 1". */
    public static function numbered(string $code): string
    {
        $lines = self::lines($code);
        $width = strlen((string) count($lines));

        return implode("\n", array_map(
            fn (string $line, int $index): string => str_pad((string) ($index + 1), $width, ' ', STR_PAD_LEFT).'| '.$line,
            $lines,
            array_keys($lines),
        ));
    }

    /**
     * @return list<string>
     */
    private static function lines(string $code): array
    {
        $code = rtrim(str_replace("\r\n", "\n", $code), "\n");

        return $code === '' ? [] : explode("\n", $code);
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return list<array{0: string, 1: string, 2: int|null}> [mark, line, new line number]
     */
    private static function operations(array $before, array $after): array
    {
        $rows = count($before);
        $columns = count($after);
        $table = array_fill(0, $rows + 1, array_fill(0, $columns + 1, 0));

        for ($i = $rows - 1; $i >= 0; $i--) {
            for ($j = $columns - 1; $j >= 0; $j--) {
                $table[$i][$j] = $before[$i] === $after[$j]
                    ? $table[$i + 1][$j + 1] + 1
                    : max($table[$i + 1][$j], $table[$i][$j + 1]);
            }
        }

        $operations = [];
        $i = 0;
        $j = 0;

        while ($i < $rows || $j < $columns) {
            if ($i < $rows && $j < $columns && $before[$i] === $after[$j]) {
                $operations[] = [' ', $after[$j], $j + 1];
                $i++;
                $j++;
            } elseif ($i < $rows && ($j === $columns || $table[$i + 1][$j] >= $table[$i][$j + 1])) {
                $operations[] = ['-', $before[$i], null];
                $i++;
            } else {
                $operations[] = ['+', $after[$j], $j + 1];
                $j++;
            }
        }

        return $operations;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int|null}>  $operations
     */
    private static function hunks(array $operations): string
    {
        $keep = [];

        foreach ($operations as $index => $operation) {
            if ($operation[0] !== ' ') {
                for ($k = max(0, $index - self::CONTEXT); $k <= min(count($operations) - 1, $index + self::CONTEXT); $k++) {
                    $keep[$k] = true;
                }
            }
        }

        $output = [];
        $previous = null;

        foreach ($operations as $index => [$mark, $line, $number]) {
            if (! isset($keep[$index])) {
                continue;
            }

            if ($previous !== null && $index > $previous + 1) {
                $output[] = '   ...';
            }

            $label = $number === null ? '    ' : str_pad((string) $number, 4, ' ', STR_PAD_LEFT);
            $output[] = "{$mark}{$label}| {$line}";
            $previous = $index;
        }

        return implode("\n", $output);
    }
}
