<?php

namespace App\Ai\Tools;

use App\Enums\GenerationStep;
use App\Enums\MaterialParseStatus;
use App\Services\Generation\GenerationRun;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Parsed text of the attached materials, any files and pages in one call.
 */
class ReadMaterial implements Tool
{
    use SelectsMaterialPages;

    /** Most characters returned by one call. */
    private const BUDGET = 80_000;

    public function __construct(private readonly GenerationRun $run) {}

    public function name(): string
    {
        return 'read_material';
    }

    public function description(): Stringable|string
    {
        return 'Read the parsed text (markdown) of attached material pages. Ask for several files and pages in one call. '
            .'Omit pages to read a whole file.';
    }

    public function handle(Request $request): Stringable|string
    {
        $this->run->progress(GenerationStep::ReadingMaterial);

        $blocks = [];
        $used = 0;
        $selections = $this->selections($request);

        if ($selections !== []) {
            $this->run->note('read', 'Membaca '.$this->selectionLabel($selections));
        }

        foreach ($selections as [$number, $material, $fileName, $pages]) {
            if ($material->parse_status !== MaterialParseStatus::Parsed) {
                $blocks[] = "=== File {$number} ({$fileName}) has no parsed text; use view_material to look at it. ===";

                continue;
            }

            $byPage = collect($material->pages)->keyBy('page');

            foreach ($pages ?? $byPage->keys()->all() as $page) {
                $markdown = $byPage[$page]['markdown'] ?? null;

                if ($markdown === null) {
                    $blocks[] = "=== File {$number} ({$fileName}) has no page {$page}; it has {$byPage->count()} pages. ===";

                    continue;
                }

                if ($used + mb_strlen($markdown) > self::BUDGET) {
                    $blocks[] = "=== Stopped before file {$number} page {$page}: too much text for one call. Ask for the remaining pages in another call. ===";

                    break 2;
                }

                $used += mb_strlen($markdown);
                $blocks[] = "=== File {$number} ({$fileName}), page {$page} ===\n{$markdown}";
            }
        }

        return $blocks === [] ? 'Nothing matched. Files are numbered from 1.' : implode("\n\n", $blocks);
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->selectionSchema($schema);
    }
}
