<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/** What an AI call was made for; one row per call in ai_usage_logs. */
enum AiFeature: string
{
    use HasValues;

    case Generate = 'generate';
    case Review = 'review';
    case ReviewSummary = 'review_summary';
    case Embedding = 'embedding';
    case Transcription = 'transcription';
    case MaterialParse = 'material_parse';

    public static function defaultValue(): string
    {
        return self::Generate->value;
    }

    public function label(): string
    {
        return match ($this) {
            self::Generate => 'Generate soal',
            self::Review => 'Review AI',
            self::ReviewSummary => 'Ringkasan chat',
            self::Embedding => 'Cek duplikat',
            self::Transcription => 'Input suara',
            self::MaterialParse => 'Baca materi',
        };
    }
}
