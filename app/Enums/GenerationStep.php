<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Progress steps of a generation, shown on its progress page. The frontend
 * holds the labels ("Mengecek soal sebelumnya", ...).
 */
enum GenerationStep: string
{
    use HasValues;

    case CheckingPrevious = 'checking_previous';
    case ReadingMaterial = 'reading_material';
    case Drafting = 'drafting';
    case TestingCode = 'testing_code';
    case Validating = 'validating';
    case Asking = 'asking';
    case Publishing = 'publishing';

    public static function defaultValue(): string
    {
        return self::Drafting->value;
    }
}
