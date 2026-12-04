<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum AttemptStatus: string
{
    use HasValues;

    case Running = 'running';
    case Passed = 'passed';
    case GaveUp = 'gave_up';

    public static function defaultValue(): string
    {
        return self::Running->value;
    }

    public function isFinished(): bool
    {
        return $this !== self::Running;
    }
}
