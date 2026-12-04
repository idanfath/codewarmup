<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ReviewMessageRole: string
{
    use HasValues;

    case User = 'user';
    case Assistant = 'assistant';

    public static function defaultValue(): string
    {
        return self::Assistant->value;
    }
}
