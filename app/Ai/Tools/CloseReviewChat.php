<?php

namespace App\Ai\Tools;

use App\Services\Review\ReviewChatService;
use App\Services\Review\ReviewTurn;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Closes this attempt's review chat for good, after two warnings in earlier
 * replies. The student cannot undo it and is notified.
 */
class CloseReviewChat implements Tool
{
    public function __construct(
        private readonly ReviewTurn $turn,
        private readonly ReviewChatService $chat,
    ) {}

    public function name(): string
    {
        return 'close_chat';
    }

    public function description(): Stringable|string
    {
        return 'Close this review chat for good. Only after the student already got '.ReviewChatService::WARNINGS_BEFORE_CLOSE.' warnings in earlier replies '
            .'and tries to exploit the chat again. The student cannot reopen it.';
    }

    public function handle(Request $request): Stringable|string
    {
        $reason = trim((string) $request->string('reason'));
        $warnings = $this->turn->warnings();

        if ($reason === '') {
            return 'Give the reason the student will read.';
        }

        if ($this->turn->closed()) {
            return 'The chat is already closed.';
        }

        if ($warnings < ReviewChatService::WARNINGS_BEFORE_CLOSE || $this->turn->warned()) {
            return 'You cannot close the chat yet: the student needs '.ReviewChatService::WARNINGS_BEFORE_CLOSE
                .' warnings in earlier replies first (now '.$warnings.'). Use warn_student if this is an exploit attempt.';
        }

        $this->chat->close($this->turn, mb_substr($reason, 0, 500));

        return 'The chat is closed. Write one or two short sentences saying it is closed and why. Add no follow-up suggestions.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reason' => $schema->string()->description('Indonesian, addressed to the student as "kamu": why the chat is closed.')->required(),
        ];
    }
}
