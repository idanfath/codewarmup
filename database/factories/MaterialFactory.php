<?php

namespace Database\Factories;

use App\Enums\MaterialParseStatus;
use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    public function definition(): array
    {
        $hash = hash('sha256', fake()->uuid());

        return [
            'file_hash' => $hash,
            'mime_type' => 'application/pdf',
            'size_bytes' => 2048,
            'storage_path' => "materials/{$hash}.pdf",
            'parse_status' => MaterialParseStatus::Parsed,
            'pages' => [
                ['page' => 1, 'markdown' => "# Modul 4: Linked List\n\nTiap node menyimpan nilai dan pointer next."],
                ['page' => 2, 'markdown' => 'Gambar 4.1: hapus node bernilai 7.'],
            ],
        ];
    }
}
