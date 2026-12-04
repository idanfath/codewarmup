<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ReviewMessageStatus: string
{
    use HasValues;

    /** The reply is being written; its content grows while the model streams. */
    case Streaming = 'streaming';
    case Done = 'done';
    case Failed = 'failed';

    public static function defaultValue(): string
    {
        return self::Done->value;
    }
}
