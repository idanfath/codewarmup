<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use App\Enums\ProgrammingLanguage;
use Database\Factories\AttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One go at a problem. drafts holds the code being typed, per language, so
 * switching languages or devices does not lose work.
 */
#[Guarded(['id', 'running_user_id'])]
#[Hidden(['running_user_id'])]
class Attempt extends Model
{
    /** @use HasFactory<AttemptFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'language' => ProgrammingLanguage::class,
            'drafts' => 'array',
            'score_breakdown' => 'array',
            'review_summary_through' => 'integer',
            'review_warnings' => 'integer',
            'review_closed_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Problem, $this> */
    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    /** @return HasMany<Snapshot, $this> */
    public function snapshots(): HasMany
    {
        return $this->hasMany(Snapshot::class)->orderBy('number');
    }

    /** @return HasMany<HintEvent, $this> */
    public function hintEvents(): HasMany
    {
        return $this->hasMany(HintEvent::class)->orderBy('level');
    }

    /** @return HasMany<ReviewMessage, $this> */
    public function reviewMessages(): HasMany
    {
        return $this->hasMany(ReviewMessage::class)->orderBy('id');
    }

    /** @param Builder<Attempt> $query */
    public function scopeRunning(Builder $query): void
    {
        $query->where('status', AttemptStatus::Running);
    }
}
