<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class TestCase extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'is_small' => 'boolean',
        ];
    }

    /** @return BelongsTo<Problem, $this> */
    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }
}
