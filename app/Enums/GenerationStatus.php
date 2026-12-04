<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Lifecycle of a generate job (SRS 6.3, NF-03). queued, running and
 * awaiting_answer are active: they count as the user's one running thing
 * (F-17), like a running attempt.
 */
enum GenerationStatus: string
{
    use HasValues;

    case Queued = 'queued';
    case Running = 'running';
    /** The agent asked a question (ask_user); the job waits for the answer. */
    case AwaitingAnswer = 'awaiting_answer';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    /** A question went unanswered for too long. */
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public static function defaultValue(): string
    {
        return self::Queued->value;
    }

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Queued, self::Running, self::AwaitingAnswer];
    }

    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }
}
