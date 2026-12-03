<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Theme: string
{
    use HasValues;

    case Light = 'light';
    case Dark = 'dark';
    case System = 'system';

    public static function defaultValue(): string
    {
        return self::System->value;
    }
}
