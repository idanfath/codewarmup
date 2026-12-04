<?php

namespace App\Services\Materials;

use App\Models\Material;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Files\Image;

/**
 * Original material pages as images, for the agent to look at (figures,
 * tables, photos the parse got wrong). PDF pages are rendered once with
 * pdftoppm (poppler-utils) and cached next to the file.
 */
class MaterialPages
{
    private const DPI = 110;

    /**
     * @throws MaterialParseFailed when the page does not exist or cannot be rendered
     */
    public function image(Material $material, int $page): Image
    {
        $disk = Storage::disk(Material::DISK);

        if (! $material->isPdf()) {
            if ($page !== 1) {
                throw new MaterialParseFailed('A photo has only page 1.');
            }

            return Image::fromPath($disk->path($material->storage_path), $material->mime_type);
        }

        $cached = "materials/pages/{$material->file_hash}-{$page}.png";

        if (! $disk->exists($cached)) {
            $disk->makeDirectory('materials/pages');
            $prefix = $disk->path("materials/pages/{$material->file_hash}-{$page}-render");

            $result = Process::timeout(60)->run([
                'pdftoppm', '-png', '-singlefile', '-r', (string) self::DPI,
                '-f', (string) $page, '-l', (string) $page,
                $disk->path($material->storage_path), $prefix,
            ]);

            if ($result->failed() || ! is_file("{$prefix}.png")) {
                throw new MaterialParseFailed("Page {$page} could not be rendered.");
            }

            rename("{$prefix}.png", $disk->path($cached));
        }

        return Image::fromPath($disk->path($cached), 'image/png');
    }

    /**
     * Page count of a PDF on disk (pdfinfo), or null when it cannot be read.
     */
    public function pdfPageCount(string $path): ?int
    {
        $result = Process::timeout(20)->run(['pdfinfo', $path]);

        if ($result->failed() || ! preg_match('/^Pages:\s+(\d+)/m', $result->output(), $match)) {
            return null;
        }

        return (int) $match[1];
    }
}
