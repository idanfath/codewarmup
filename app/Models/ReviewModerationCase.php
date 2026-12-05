<?php

namespace App\Models;

use App\Enums\ModerationCaseType;
use Database\Factories\ReviewModerationCaseFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A copy of the review chat around a warning or closing by the AI
 * (ReviewModeration). The only chat text an admin can read; deleted after
 * KEEP_DAYS whether it was reviewed or not.
 */
#[Guarded(['id'])]
class ReviewModerationCase extends Model
{
    /** @use HasFactory<ReviewModerationCaseFactory> */
    use HasFactory;

    use MassPrunable;

    public const KEEP_DAYS = 90;

    protected function casts(): array
    {
        return [
            'type' => ModerationCaseType::class,
            'messages' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }

    /** @return BelongsTo<Attempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
