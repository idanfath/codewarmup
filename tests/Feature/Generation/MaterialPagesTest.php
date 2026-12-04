<?php

use App\Models\Material;
use App\Services\Materials\MaterialPages;
use App\Services\Materials\MaterialParseFailed;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Files\LocalImage;

uses(LazilyRefreshDatabase::class);

/** A one-page PDF; poppler rebuilds the missing cross-reference table. */
const ONE_PAGE_PDF = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

beforeEach(function () {
    Storage::fake(Material::DISK);
    Storage::disk(Material::DISK)->put('materials/m.pdf', ONE_PAGE_PDF);
    $this->material = Material::factory()->create(['storage_path' => 'materials/m.pdf']);
});

test('a pdf page is rendered to a png once and then reused', function () {
    $image = app(MaterialPages::class)->image($this->material, 1);
    $cached = "materials/pages/{$this->material->file_hash}-1.png";

    expect($image)->toBeInstanceOf(LocalImage::class)
        ->and(Storage::disk(Material::DISK)->get($cached))->toStartWith("\x89PNG");

    Storage::disk(Material::DISK)->put($cached, 'cached');
    app(MaterialPages::class)->image($this->material, 1);

    expect(Storage::disk(Material::DISK)->get($cached))->toBe('cached');
});

test('a page past the end cannot be rendered', function () {
    app(MaterialPages::class)->image($this->material, 2);
})->throws(MaterialParseFailed::class, 'Page 2 could not be rendered');

test('the page count of a PDF is read with pdfinfo, null when unreadable', function () {
    $disk = Storage::disk(Material::DISK);
    $disk->put('materials/rusak.pdf', 'not a pdf');

    expect(app(MaterialPages::class)->pdfPageCount($disk->path('materials/m.pdf')))->toBe(1)
        ->and(app(MaterialPages::class)->pdfPageCount($disk->path('materials/rusak.pdf')))->toBeNull();
});
