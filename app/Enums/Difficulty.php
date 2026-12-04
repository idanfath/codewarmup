<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum Difficulty: string
{
    use HasValues;

    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';

    public static function defaultValue(): string
    {
        return self::Easy->value;
    }
}
