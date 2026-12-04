<?php

namespace App\Jobs;

use App\Enums\ReviewMessageStatus;
use App\Models\ReviewMessage;
use App\Services\Review\ReviewChatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Writes one AI review reply. Never retried, since a retry would pay for the
 * model again; the user can ask for it once more instead.
 */
class RunReviewReply implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public function __construct(public ReviewMessage $reply)
    {
        $this->afterCommit();
    }

    public function handle(ReviewChatService $service): void
    {
        $service->run($this->reply);
    }

    /**
     * A timeout or worker crash ends up here without reaching the service.
     */
    public function failed(?Throwable $exception): void
    {
        $reply = $this->reply->fresh();

        if ($reply?->status === ReviewMessageStatus::Streaming) {
            app(ReviewChatService::class)->fail($reply);
        }
    }
}
