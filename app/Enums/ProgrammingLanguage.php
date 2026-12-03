<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

enum ProgrammingLanguage: string
{
    use HasValues;

    case Python = 'python';
    case Cpp = 'cpp';
    case Java = 'java';
    case Javascript = 'javascript';
    case C = 'c';
    case Go = 'go';

    public static function defaultValue(): string
    {
        return self::Python->value;
    }
}
