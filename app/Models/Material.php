<?php

namespace App\Models;

use App\Enums\MaterialParseStatus;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * An uploaded PDF or photo, stored once per content hash and shared by every
 * job and problem that uses the same bytes (SRS F-02, 6.2, NF-07). `pages` is
 * the parse, for the AI only; people always see the original file.
 */
#[Guarded(['id'])]
#[Hidden(['pages', 'storage_path'])]
class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory;

    public const DISK = 'local';

    protected function casts(): array
    {
        return [
            'parse_status' => MaterialParseStatus::class,
            'pages' => 'array',
        ];
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function pageCount(): int
    {
        return $this->isPdf() ? count($this->pages ?? []) : 1;
    }

    /** @return BelongsToMany<Problem, $this> */
    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class)->withPivot(['file_name', 'position']);
    }

    /** @return BelongsToMany<GenerationJob, $this> */
    public function generationJobs(): BelongsToMany
    {
        return $this->belongsToMany(GenerationJob::class)->withPivot(['file_name', 'position']);
    }
}
