<?php

namespace App\Models;

use App\Enums\AiFeature;
use Database\Factories\AiUsageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One paid AI call: tokens, searches, audio or pages, and its estimated cost
 * (App\Services\Ai\AiUsageRecorder). Never holds prompts or replies.
 */
#[Guarded(['id'])]
class AiUsageLog extends Model
{
    /** @use HasFactory<AiUsageLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'feature' => AiFeature::class,
            'audio_seconds' => 'float',
            'cost_usd' => 'float',
            'tester' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
