<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum MaterialParseStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Parsed = 'parsed';
    case Failed = 'failed';

    public static function defaultValue(): string
    {
        return self::Pending->value;
    }
}
