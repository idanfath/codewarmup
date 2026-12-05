<?php

namespace App\Services\Review;

use App\Enums\ModerationCaseType;
use App\Models\Attempt;
use App\Models\ReviewMessage;
use Illuminate\Support\Facades\DB;

/**
 * One review reply while it is written, shared by the review chat's tools:
 * the lines of its activity (web searches, code runs) and whether it warned
 * the student or closed the chat.
 *
 * The SDK copies the agent (and so this object) between steps, so nothing
 * is kept in memory: every read and write goes to the database.
 */
class ReviewTurn
{
    /** Most activity lines kept on one reply. */
    private const MAX_ACTIVITY = 20;

    public function __construct(
        public readonly Attempt $attempt,
        public readonly ReviewMessage $reply,
    ) {}

    public function webSearch(): bool
    {
        return $this->reply->web_search;
    }

    public function warned(): bool
    {
        return ($this->freshReply()->notice['type'] ?? null) === 'warning';
    }

    public function closed(): bool
    {
        return Attempt::query()->whereKey($this->attempt->id)->whereNotNull('review_closed_at')->exists();
    }

    /**
     * Gives the next warning, at most one per reply and never past the
     * limit. Returns its number, or null when none was given.
     */
    public function warn(string $reason, int $limit): ?int
    {
        return DB::transaction(function () use ($reason, $limit): ?int {
            $attempt = Attempt::query()->lockForUpdate()->findOrFail($this->attempt->id);

            if ($this->warned() || $attempt->review_warnings >= $limit) {
                return null;
            }

            $attempt->increment('review_warnings');
            $this->freshReply()->update(['notice' => ['type' => 'warning', 'number' => $attempt->review_warnings, 'reason' => $reason]]);
            app(ReviewModeration::class)->record($this, ModerationCaseType::Warning, $reason);

            return $attempt->review_warnings;
        });
    }

    public function warnings(): int
    {
        return (int) Attempt::query()->whereKey($this->attempt->id)->value('review_warnings');
    }

    /**
     * Adds a line under the reply and returns its position, so a running
     * line can be replaced by its outcome. kind picks the icon: search, run.
     */
    public function note(string $kind, string $text, ?string $tone = null): int
    {
        return DB::transaction(function () use ($kind, $text, $tone): int {
            $reply = $this->freshReply(lock: true);
            $activity = $reply->activity ?? [];

            if (count($activity) >= self::MAX_ACTIVITY) {
                return -1;
            }

            $activity[] = ['kind' => $kind, 'text' => $text] + ($tone !== null ? ['tone' => $tone] : []);
            $reply->update(['activity' => $activity]);

            return array_key_last($activity);
        });
    }

    public function finish(int $position, string $text, string $tone): void
    {
        DB::transaction(function () use ($position, $text, $tone): void {
            $reply = $this->freshReply(lock: true);
            $activity = $reply->activity ?? [];

            if (! isset($activity[$position])) {
                return;
            }

            $activity[$position] = ['kind' => $activity[$position]['kind'], 'text' => $text, 'tone' => $tone];
            $reply->update(['activity' => $activity]);
        });
    }

    private function freshReply(bool $lock = false): ReviewMessage
    {
        return ReviewMessage::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($this->reply->id);
    }
}
