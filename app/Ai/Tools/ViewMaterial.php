<?php

namespace App\Ai\Tools;

use App\Enums\GenerationStep;
use App\Services\Generation\GenerationRun;
use App\Services\Materials\MaterialPages;
use App\Services\Materials\MaterialParseFailed;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Original pages and photos as images. Tool results can only be text, so the
 * images are queued and GenerationSteps shows them before the next step.
 */
class ViewMaterial implements Tool
{
    use SelectsMaterialPages;

    /** Most images one call may queue. */
    public const MAX_IMAGES = 8;

    public function __construct(
        private readonly GenerationRun $run,
        private readonly MaterialPages $pages,
    ) {}

    public function name(): string
    {
        return 'view_material';
    }

    public function description(): Stringable|string
    {
        return 'Look at original material pages or photos as images, for figures, tables, formulas or text the parse got wrong. '
            .'Ask for several files and pages in one call (up to '.self::MAX_IMAGES.' images). A photo has only page 1.';
    }

    public function handle(Request $request): Stringable|string
    {
        $this->run->progress(GenerationStep::ReadingMaterial);

        $queued = [];
        $problems = [];
        $selections = $this->selections($request);

        if ($selections !== []) {
            $this->run->note('view', 'Melihat gambar '.$this->selectionLabel($selections));
        }

        foreach ($selections as [$number, $material, $fileName, $pages]) {
            foreach ($pages ?? range(1, max(1, $material->pageCount())) as $page) {
                $label = "File {$number} ({$fileName}), page {$page}";

                if (count($queued) >= self::MAX_IMAGES) {
                    $problems[] = "{$label}: over ".self::MAX_IMAGES.' images, ask again in another call.';

                    break 2;
                }

                try {
                    $this->run->pendingImages[] = ['label' => $label, 'image' => $this->pages->image($material, $page)];
                    $queued[] = $label;
                } catch (MaterialParseFailed $e) {
                    $problems[] = "{$label}: {$e->getMessage()}";
                }
            }
        }

        $reply = $queued === []
            ? 'No images queued. Files are numbered from 1.'
            : 'These images are shown to you in the next message: '.implode('; ', $queued).'.';

        return $problems === [] ? $reply : $reply."\nNot shown:\n- ".implode("\n- ", $problems);
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->selectionSchema($schema);
    }
}
