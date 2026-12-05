<?php

namespace App\Services\Review;

use App\Ai\Agents\ReviewChat;
use App\Ai\Agents\ReviewSummarizer;
use App\Enums\ModerationCaseType;
use App\Enums\NotificationTargetType;
use App\Enums\ReviewMessageRole;
use App\Enums\ReviewMessageStatus;
use App\Jobs\RunReviewReply;
use App\Models\Attempt;
use App\Models\ReviewMessage;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Streaming\Events\Error;
use Laravel\Ai\Streaming\Events\ProviderToolEvent;
use Laravel\Ai\Streaming\Events\ReasoningDelta;
use Laravel\Ai\Streaming\Events\TextDelta;
use RuntimeException;
use Throwable;

/**
 * The AI review chat of a finished attempt (SRS F-13, F-14, F-19). Each
 * reply runs in a queued job that streams the model and saves the growing
 * text, so the page shows it as it is written and a closed tab loses nothing.
 */
class ReviewChatService
{
    public const MAX_QUESTION_CHARS = 2000;

    /** Newest messages left out of the summary, sent to the model as they are. */
    private const KEEP_AFTER_SUMMARY = 12;

    /** Seconds between saves while a reply streams in. */
    private const SAVE_EVERY = 0.35;

    /** A reply still streaming after this many seconds is treated as lost. */
    public const STALE_SECONDS = 180;

    /** Warnings the tutor must give before it may close the chat. */
    public const WARNINGS_BEFORE_CLOSE = 2;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Starts the opening review the first time the review page is shown.
     */
    public function ensureOpening(Attempt $attempt): void
    {
        if (! $attempt->status->isFinished() || $attempt->reviewMessages()->exists()) {
            return;
        }

        $reply = DB::transaction(function () use ($attempt): ?ReviewMessage {
            Attempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($attempt->reviewMessages()->exists()) {
                return null;
            }

            return $this->placeholder($attempt);
        });

        if ($reply !== null) {
            RunReviewReply::dispatch($reply);
        }
    }

    /**
     * @throws ReviewBusy
     */
    public function ask(Attempt $attempt, string $question, bool $webSearch = true): void
    {
        $reply = DB::transaction(function () use ($attempt, $question, $webSearch): ReviewMessage {
            // The user row is locked too, so chats of two attempts cannot both take the last question.
            $user = User::query()->lockForUpdate()->findOrFail($attempt->user_id);
            $locked = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($locked->review_closed_at !== null) {
                throw new ReviewBusy('Chat ini sudah ditutup.');
            }

            $quota = $this->quota($user);

            if ($quota['left'] === 0) {
                throw new ReviewBusy(sprintf(
                    'Batas %d pertanyaan per %d jam tercapai. Kamu bisa bertanya lagi pukul %s.',
                    $quota['limit'],
                    config('ai.review.window_hours'),
                    CarbonImmutable::parse($quota['nextAt'])->setTimezone($user->timezone ?? config('app.timezone'))->format('H.i'),
                ));
            }

            if ($this->isBusy($attempt)) {
                throw new ReviewBusy('AI masih menulis jawaban. Tunggu sebentar.');
            }

            $attempt->reviewMessages()->create([
                'role' => ReviewMessageRole::User,
                'content' => $question,
                'status' => ReviewMessageStatus::Done,
            ]);

            return $this->placeholder($attempt, $webSearch);
        });

        RunReviewReply::dispatch($reply);
    }

    /**
     * Writes a failed (or lost) last reply again.
     *
     * @throws ReviewBusy
     */
    public function retry(Attempt $attempt): void
    {
        $reply = DB::transaction(function () use ($attempt): ReviewMessage {
            $locked = Attempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($locked->review_closed_at !== null) {
                throw new ReviewBusy('Chat ini sudah ditutup.');
            }

            $last = $attempt->reviewMessages()->reorder('id', 'desc')->first();

            if ($last === null || $last->role !== ReviewMessageRole::Assistant || ! $this->hasFailed($last)) {
                throw new ReviewBusy('Tidak ada jawaban yang perlu diulang.');
            }

            // A warning from the failed reply is taken back; the new reply decides again.
            if (($last->notice['type'] ?? null) === 'warning' && $locked->review_warnings > 0) {
                $locked->decrement('review_warnings');
                app(ReviewModeration::class)->forgetWarning($locked, $last);
            }

            $last->update(['status' => ReviewMessageStatus::Streaming, 'content' => '', 'suggestions' => null, 'activity' => null, 'notice' => null]);

            return $last;
        });

        RunReviewReply::dispatch($reply);
    }

    /**
     * Streams one reply from the model into its message.
     */
    public function run(ReviewMessage $reply): void
    {
        $attempt = $reply->attempt;
        $question = $attempt->reviewMessages()
            ->where('id', '<', $reply->id)
            ->reorder('id', 'desc')
            ->first();

        $prompt = $question?->role === ReviewMessageRole::User ? $question->content : ReviewChat::OPENING_PROMPT;
        $this->summarizeOlder($attempt, $question);
        $text = '';
        $thinking = '';
        $savedAt = microtime(true);
        $turn = new ReviewTurn($attempt, $reply);

        try {
            foreach ((new ReviewChat($attempt, $question, $turn))->stream($prompt) as $event) {
                if ($event instanceof Error) {
                    throw new RuntimeException($event->message);
                }

                if ($event instanceof ProviderToolEvent) {
                    if ($event->type === 'google_search' && $event->status === 'completed') {
                        $turn->note('search', 'Mencari di web');
                    }

                    continue;
                }

                if ($event instanceof ReasoningDelta) {
                    $thinking .= $event->delta;
                } elseif ($event instanceof TextDelta) {
                    $text .= $event->delta;
                } else {
                    continue;
                }

                if (microtime(true) - $savedAt >= self::SAVE_EVERY) {
                    $reply->update(['content' => $text, 'thinking' => $thinking === '' ? null : $thinking]);
                    $savedAt = microtime(true);
                }
            }
        } catch (Throwable $exception) {
            Log::warning('Review reply failed', ['message' => $reply->id, 'error' => $exception->getMessage()]);
            $this->fail($reply);

            return;
        }

        if (trim($text) === '') {
            $this->fail($reply);

            return;
        }

        $cleaned = (new ReviewReferences($attempt))->clean($text);

        $reply->update([
            'content' => $cleaned['content'],
            'thinking' => trim($thinking) === '' ? null : trim($thinking),
            'suggestions' => $turn->closed() ? [] : $cleaned['suggestions'],
            'status' => ReviewMessageStatus::Done,
        ]);
    }

    /**
     * Closes the attempt's chat for good (close_chat, after two warnings)
     * and tells the student.
     */
    public function close(ReviewTurn $turn, string $reason): void
    {
        $attempt = $turn->attempt;

        $attempt->update(['review_closed_at' => now(), 'review_closed_reason' => $reason]);
        app(ReviewModeration::class)->record($turn, ModerationCaseType::Closed, $reason);
        ReviewMessage::query()->whereKey($turn->reply->id)->update(['notice' => json_encode(['type' => 'closed', 'reason' => $reason])]);

        $this->notifications->send(
            title: 'Chat review ditutup',
            targetType: NotificationTargetType::User,
            createdBy: null,
            body: "Chat review untuk \"{$attempt->problem->title}\" ditutup oleh AI: {$reason}",
            recipientIds: [$attempt->user_id],
            action_url: route('app.attempts.show', $attempt, false),
            action_label: 'Lihat',
        );
    }

    /**
     * Once the chat outgrows the history sent to the model, the older
     * messages are folded into the attempt's running summary (SRS 6.6).
     * Kept best effort: a failed summary only means older messages drop out.
     */
    private function summarizeOlder(Attempt $attempt, ?ReviewMessage $before): void
    {
        $messages = $attempt->reviewMessages()
            ->where('status', ReviewMessageStatus::Done)
            ->when($attempt->review_summary_through, fn ($query, int $through) => $query->where('id', '>', $through))
            ->when($before, fn ($query) => $query->where('id', '<', $before->id))
            ->get();

        if ($messages->count() < ReviewChat::HISTORY) {
            return;
        }

        $older = $messages->take($messages->count() - self::KEEP_AFTER_SUMMARY);
        $transcript = $older
            ->map(fn (ReviewMessage $message): string => ($message->role === ReviewMessageRole::User ? 'Student: ' : 'Tutor: ').$message->content)
            ->implode("\n\n");

        $prompt = (filled($attempt->review_summary) ? "Earlier summary:\n{$attempt->review_summary}\n\n" : '')
            ."Chat to summarise:\n{$transcript}";

        try {
            $summary = trim((string) (new ReviewSummarizer($attempt))->prompt($prompt)->text);
        } catch (Throwable $exception) {
            Log::warning('Review summary failed', ['attempt' => $attempt->id, 'error' => $exception->getMessage()]);

            return;
        }

        if ($summary !== '') {
            $attempt->update(['review_summary' => $summary, 'review_summary_through' => $older->last()->id]);
        }
    }

    /**
     * Questions the user may still send across all review chats in the
     * rolling window. Only the user's own questions count: the opening
     * review and retried replies are free.
     *
     * Testers have no limit.
     *
     * @return array{limit: int, left: int, nextAt: string|null, unlimited: bool} nextAt is when the next question frees up, set once none are left
     */
    public function quota(User $user): array
    {
        $limit = (int) config('ai.review.window_limit');

        if ($user->isTester()) {
            return ['limit' => $limit, 'left' => $limit, 'nextAt' => null, 'unlimited' => true];
        }

        $sent = ReviewMessage::query()
            ->where('role', ReviewMessageRole::User)
            ->where('created_at', '>=', now()->subHours((int) config('ai.review.window_hours')))
            ->whereHas('attempt', fn ($query) => $query->where('user_id', $user->id))
            ->reorder('created_at')
            ->pluck('created_at');

        $left = max(0, $limit - $sent->count());
        // The oldest question that still blocks the limit leaves the window first.
        $freesFirst = $sent->get($sent->count() - $limit);

        return [
            'limit' => $limit,
            'left' => $left,
            'nextAt' => $left === 0 && $freesFirst !== null
                ? $freesFirst->copy()->addHours((int) config('ai.review.window_hours'))->toIso8601String()
                : null,
            'unlimited' => false,
        ];
    }

    public function fail(ReviewMessage $reply): void
    {
        $reply->update(['status' => ReviewMessageStatus::Failed, 'content' => '']);
    }

    public function isBusy(Attempt $attempt): bool
    {
        return $attempt->reviewMessages()
            ->where('status', ReviewMessageStatus::Streaming)
            ->where('updated_at', '>=', now()->subSeconds(self::STALE_SECONDS))
            ->exists();
    }

    /** Failed, or streaming for so long that its job must have died. */
    public function hasFailed(ReviewMessage $message): bool
    {
        return $message->status === ReviewMessageStatus::Failed
            || ($message->status === ReviewMessageStatus::Streaming && $message->updated_at->lt(now()->subSeconds(self::STALE_SECONDS)));
    }

    private function placeholder(Attempt $attempt, bool $webSearch = true): ReviewMessage
    {
        return $attempt->reviewMessages()->create([
            'role' => ReviewMessageRole::Assistant,
            'content' => '',
            'status' => ReviewMessageStatus::Streaming,
            'web_search' => $webSearch,
        ]);
    }
}
