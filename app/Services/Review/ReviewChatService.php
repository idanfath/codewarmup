<?php

namespace App\Services\Review;

use App\Ai\Agents\ReviewChat;
use App\Ai\Agents\ReviewSummarizer;
use App\Enums\ReviewMessageRole;
use App\Enums\ReviewMessageStatus;
use App\Jobs\RunReviewReply;
use App\Models\Attempt;
use App\Models\ReviewMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Streaming\Events\Error;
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
    /** Questions a user may ask about one attempt. */
    public const MAX_QUESTIONS = 30;

    public const MAX_QUESTION_CHARS = 2000;

    /** Newest messages left out of the summary, sent to the model as they are. */
    private const KEEP_AFTER_SUMMARY = 12;

    /** Seconds between saves while a reply streams in. */
    private const SAVE_EVERY = 0.35;

    /** A reply still streaming after this many seconds is treated as lost. */
    public const STALE_SECONDS = 180;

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
    public function ask(Attempt $attempt, string $question): void
    {
        $reply = DB::transaction(function () use ($attempt, $question): ReviewMessage {
            Attempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($this->isBusy($attempt)) {
                throw new ReviewBusy('AI masih menulis jawaban. Tunggu sebentar.');
            }

            if ($attempt->reviewMessages()->where('role', ReviewMessageRole::User)->count() >= self::MAX_QUESTIONS) {
                throw new ReviewBusy('Batas pertanyaan untuk attempt ini sudah tercapai.');
            }

            $attempt->reviewMessages()->create([
                'role' => ReviewMessageRole::User,
                'content' => $question,
                'status' => ReviewMessageStatus::Done,
            ]);

            return $this->placeholder($attempt);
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
            Attempt::query()->lockForUpdate()->findOrFail($attempt->id);

            $last = $attempt->reviewMessages()->reorder('id', 'desc')->first();

            if ($last === null || $last->role !== ReviewMessageRole::Assistant || ! $this->hasFailed($last)) {
                throw new ReviewBusy('Tidak ada jawaban yang perlu diulang.');
            }

            $last->update(['status' => ReviewMessageStatus::Streaming, 'content' => '', 'suggestions' => null]);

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

        try {
            foreach ((new ReviewChat($attempt, $question))->stream($prompt) as $event) {
                if ($event instanceof Error) {
                    throw new RuntimeException($event->message);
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
            'suggestions' => $cleaned['suggestions'],
            'status' => ReviewMessageStatus::Done,
        ]);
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
            $summary = trim((string) ReviewSummarizer::make()->prompt($prompt)->text);
        } catch (Throwable $exception) {
            Log::warning('Review summary failed', ['attempt' => $attempt->id, 'error' => $exception->getMessage()]);

            return;
        }

        if ($summary !== '') {
            $attempt->update(['review_summary' => $summary, 'review_summary_through' => $older->last()->id]);
        }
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

    private function placeholder(Attempt $attempt): ReviewMessage
    {
        return $attempt->reviewMessages()->create([
            'role' => ReviewMessageRole::Assistant,
            'content' => '',
            'status' => ReviewMessageStatus::Streaming,
        ]);
    }
}
