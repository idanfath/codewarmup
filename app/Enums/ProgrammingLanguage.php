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

    /**
     * The name shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Python => 'Python',
            self::Cpp => 'C++',
            self::Java => 'Java',
            self::Javascript => 'JavaScript',
            self::C => 'C',
            self::Go => 'Go',
        };
    }
}
