<?php

namespace App\Models;

use App\Enums\GenerationStatus;
use App\Enums\ProgrammingLanguage;
use Database\Factories\GenerationJobFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One "generate a problem" request (SRS 6.3): the description, attached
 * materials, the agent's questions and the user's answers, progress for the
 * screen, and the draft and validation log kept for debugging.
 */
#[Guarded(['id', 'active_user_id'])]
#[Hidden(['active_user_id', 'conversation_id', 'last_draft', 'validation_log'])]
class GenerationJob extends Model
{
    /** @use HasFactory<GenerationJobFactory> */
    use HasFactory;

    /** Matches the column default, so a new model has it before a refresh. */
    protected $attributes = ['language' => 'python'];

    protected function casts(): array
    {
        return [
            'status' => GenerationStatus::class,
            'questions' => 'array',
            'answers' => 'array',
            'question_rounds' => 'array',
            'web_search' => 'boolean',
            'language' => ProgrammingLanguage::class,
            'answer_deadline' => 'datetime',
            'progress' => 'array',
            'activity' => 'array',
            'last_draft' => 'array',
            'validation_log' => 'array',
            'warnings' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', GenerationStatus::active());
    }

    /**
     * Unanswered questions expire after their deadline (SRS 6.3). The
     * scheduler does this every minute; callers that must not wait for it
     * (F-17 checks, the page) call this first.
     */
    public function expireIfLate(): void
    {
        if ($this->status === GenerationStatus::AwaitingAnswer && $this->answer_deadline?->isPast()) {
            $this->update(['status' => GenerationStatus::Expired, 'finished_at' => now()]);
        }
    }

    /** How many more times the agent may stop to ask the user. */
    public function questionRoundsLeft(): int
    {
        return max(0, (int) config('ai.generation.max_question_rounds') - count($this->question_rounds ?? []));
    }

    /**
     * Records the user's answers to the latest round and queues the agent
     * again.
     *
     * @param  list<string>  $answers
     */
    public function answer(array $answers): void
    {
        $rounds = $this->question_rounds ?? [];

        if ($rounds !== []) {
            $rounds[array_key_last($rounds)]['answers'] = $answers;
        }

        $this->update([
            'answers' => $answers,
            'question_rounds' => $rounds,
            'status' => GenerationStatus::Queued,
        ]);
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

    /** @return BelongsToMany<Material, $this> */
    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class)
            ->withPivot(['file_name', 'position'])
            ->orderByPivot('position');
    }
}
