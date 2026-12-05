<?php

namespace App\Models;

use App\Enums\ReviewMessageRole;
use App\Enums\ReviewMessageStatus;
use Database\Factories\ReviewMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message of an attempt's AI review chat. The first assistant message is
 * the opening review; it has no user message before it.
 */
#[Guarded(['id'])]
class ReviewMessage extends Model
{
    /** @use HasFactory<ReviewMessageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'role' => ReviewMessageRole::class,
            'status' => ReviewMessageStatus::class,
            'suggestions' => 'array',
            'web_search' => 'boolean',
            'activity' => 'array',
            'notice' => 'array',
        ];
    }

    /** @return BelongsTo<Attempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }
}
