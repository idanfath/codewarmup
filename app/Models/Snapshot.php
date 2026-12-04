<?php

namespace App\Models;

use App\Enums\ProgrammingLanguage;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The code of one submit and how it did on every test. */
#[Guarded(['id'])]
class Snapshot extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'language' => ProgrammingLanguage::class,
            'test_results' => 'array',
            'first_failure' => 'array',
        ];
    }

    /** @return BelongsTo<Attempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    public function passedAll(): bool
    {
        return $this->passed_tests === $this->total_tests;
    }

    /**
     * Hash of the code with trailing spaces and trailing blank lines removed,
     * so a resubmit that only differs in those is seen as the same code.
     */
    public static function hashCode(string $code): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $code);
        $normalized = rtrim(implode("\n", array_map('rtrim', $lines)), "\n");

        return hash('sha256', $normalized);
    }
}
