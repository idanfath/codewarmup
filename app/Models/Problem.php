<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\ProgrammingLanguage;
use Database\Factories\ProblemFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A problem owned by one user. The solutions never leave the server, so they
 * are hidden from serialization.
 */
#[Guarded(['id'])]
#[Hidden(['reference_solution', 'brute_force_solution', 'embedding'])]
class Problem extends Model
{
    /** @use HasFactory<ProblemFactory> */
    use HasFactory;

    /** Matches the column default, so a new model has it before a refresh. */
    protected $attributes = ['language' => 'python'];

    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
            'topics' => 'array',
            'hints' => 'array',
            'embedding' => 'array',
            'language' => ProgrammingLanguage::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<TestCase, $this> */
    public function testCases(): HasMany
    {
        return $this->hasMany(TestCase::class)->orderBy('position');
    }

    /** @return HasOne<GenerationJob, $this> The generation that made it; seeded problems have none. */
    public function generationJob(): HasOne
    {
        return $this->hasOne(GenerationJob::class);
    }

    /** @return HasMany<Attempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /** @return BelongsToMany<Material, $this> */
    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class)
            ->withPivot(['file_name', 'position'])
            ->orderByPivot('position');
    }
}
