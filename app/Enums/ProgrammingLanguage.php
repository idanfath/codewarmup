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
     * Time added to a problem's limit for this language's fixed start-up
     * cost inside the sandbox (the JVM, Node, the Go runtime). Problem limits
     * are measured from a Python reference, so Python, C and C++ get none.
     * Measured numbers and the reasoning: docs/design/attempt-spec.md.
     */
    public function startupAllowanceMs(): int
    {
        return match ($this) {
            self::Java => 1000,
            self::Go => 500,
            self::Javascript => 200,
            self::Python, self::Cpp, self::C => 0,
        };
    }
}
