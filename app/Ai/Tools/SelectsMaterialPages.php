<?php

namespace App\Ai\Tools;

use App\Models\Material;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Tools\Request;

/**
 * The `files: [{file, pages}]` argument shared by read_material and view_material.
 * Files are numbered from 1 in the order the user attached them.
 */
trait SelectsMaterialPages
{
    /**
     * @return array<string, mixed>
     */
    protected function selectionSchema(JsonSchema $schema): array
    {
        return [
            'files' => $schema->array()->min(1)->items($schema->object([
                'file' => $schema->integer()->min(1)->description('File number, from 1.')->required(),
                'pages' => $schema->array()->items($schema->integer()->min(1))->description('Page numbers, from 1. Omit for all pages.'),
            ]))->required(),
        ];
    }

    /**
     * @return list<array{0: int, 1: Material, 2: string, 3: list<int>|null}> number, material, file name, pages (null = all)
     */
    protected function selections(Request $request): array
    {
        $materials = $this->run->job->materials->values();
        $selections = [];

        foreach ((array) ($request['files'] ?? []) as $selection) {
            $number = (int) ($selection['file'] ?? 0);
            $material = $materials[$number - 1] ?? null;

            if ($material === null) {
                continue;
            }

            $pages = array_values(array_unique(array_filter(array_map('intval', (array) ($selection['pages'] ?? [])), fn (int $page): bool => $page > 0)));
            $selections[] = [$number, $material, $material->pivot->file_name, $pages === [] ? null : $pages];
        }

        return $selections;
    }

    /**
     * "materi.pdf hal. 3–5, 8" for the activity feed; all pages: just the name.
     *
     * @param  list<array{0: int, 1: Material, 2: string, 3: list<int>|null}>  $selections
     */
    protected function selectionLabel(array $selections): string
    {
        return collect($selections)->map(function (array $selection): string {
            [, , $fileName, $pages] = $selection;

            if ($pages === null) {
                return $fileName;
            }

            sort($pages);
            $ranges = [];

            foreach ($pages as $page) {
                $last = array_key_last($ranges);

                if ($last !== null && $ranges[$last][1] === $page - 1) {
                    $ranges[$last][1] = $page;
                } else {
                    $ranges[] = [$page, $page];
                }
            }

            return $fileName.' hal. '.implode(', ', array_map(
                fn (array $range): string => $range[0] === $range[1] ? (string) $range[0] : "{$range[0]}–{$range[1]}",
                $ranges,
            ));
        })->implode('; ');
    }
}
