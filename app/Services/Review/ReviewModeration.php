<?php

namespace App\Services\Review;

use App\Enums\ModerationCaseType;
use App\Enums\NotificationTargetType;
use App\Enums\ReviewMessageRole;
use App\Models\Attempt;
use App\Models\ReviewMessage;
use App\Models\ReviewModerationCase;
use App\Services\NotificationService;

/**
 * Copies the review chat around a warning or closing by the AI, so an admin
 * can check it was fair: the student's message that triggered it and up to
 * CONTEXT messages before it, but none an earlier case of the same attempt
 * already copied. Nothing else of any chat is visible to admins.
 */
class ReviewModeration
{
    public const CONTEXT = 5;

    public function __construct(private readonly NotificationService $notifications) {}

    public function record(ReviewTurn $turn, ModerationCaseType $type, string $reason): void
    {
        $attempt = $turn->attempt;
        $trigger = $attempt->reviewMessages()
            ->where('id', '<', $turn->reply->id)
            ->where('role', ReviewMessageRole::User)
            ->reorder('id', 'desc')
            ->first();

        if ($trigger === null) {
            return;
        }

        $cases = ReviewModerationCase::query()->where('attempt_id', $attempt->id);

        // A retried reply that warns again keeps the case it already has.
        if ((clone $cases)->where('trigger_message_id', $trigger->id)->where('type', $type)->exists()) {
            return;
        }

        $copiedUpTo = (int) (clone $cases)->max('trigger_message_id');
        $before = $attempt->reviewMessages()
            ->where('id', '>', $copiedUpTo)
            ->where('id', '<', $trigger->id)
            ->reorder('id', 'desc')
            ->limit(self::CONTEXT)
            ->get()
            ->reverse();

        ReviewModerationCase::query()->create([
            'attempt_id' => $attempt->id,
            'user_id' => $attempt->user_id,
            'type' => $type,
            'reason' => $reason,
            'messages' => $before->push($trigger)->map(fn (ReviewMessage $message): array => [
                'id' => $message->id,
                'role' => $message->role->value,
                'content' => $message->content,
                'at' => $message->created_at?->toIso8601String(),
            ])->values()->all(),
            'trigger_message_id' => $trigger->id,
        ]);
    }

    /**
     * A failed reply that warned is written again; its warning is taken back,
     * and so is its case.
     */
    public function forgetWarning(Attempt $attempt, ReviewMessage $reply): void
    {
        $trigger = $attempt->reviewMessages()
            ->where('id', '<', $reply->id)
            ->where('role', ReviewMessageRole::User)
            ->reorder('id', 'desc')
            ->value('id');

        ReviewModerationCase::query()
            ->where('attempt_id', $attempt->id)
            ->where('trigger_message_id', $trigger)
            ->where('type', ModerationCaseType::Warning)
            ->delete();
    }

    /**
     * An admin reopens a chat the AI closed: the chat's warnings start over
     * and the student is told.
     */
    public function reopen(Attempt $attempt): void
    {
        $attempt->update(['review_closed_at' => null, 'review_closed_reason' => null, 'review_warnings' => 0]);

        $this->notifications->send(
            title: 'Chat review dibuka lagi',
            targetType: NotificationTargetType::User,
            createdBy: null,
            body: "Admin membuka lagi chat review untuk \"{$attempt->problem->title}\". Kamu bisa bertanya lagi.",
            recipientIds: [$attempt->user_id],
            action_url: route('app.attempts.show', $attempt, false),
            action_label: 'Buka',
        );
    }
}
