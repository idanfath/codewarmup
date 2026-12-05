<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/** Why a review chat was copied for admins: the AI warned the student, or closed the chat. */
enum ModerationCaseType: string
{
    use HasValues;

    case Warning = 'warning';
    case Closed = 'closed';

    public static function defaultValue(): string
    {
        return self::Warning->value;
    }
}
