<?php

use App\Models\Problem;
use Database\Seeders\ProblemSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('problem seeder is repeatable', function () {
    $this->seed(UserSeeder::class);
    $this->seed(ProblemSeeder::class);
    $this->seed(ProblemSeeder::class);

    $perUser = count(ProblemSeeder::problems());

    expect(Problem::query()->count())->toBe($perUser * count(ProblemSeeder::OWNERS));
});

test('seed problems follow the SRS shape', function () {
    $this->seed(UserSeeder::class);
    $this->seed(ProblemSeeder::class);

    Problem::query()->with('testCases')->get()->each(function (Problem $problem) {
        $tests = $problem->testCases;

        expect($problem->hints)->toHaveCount(3)
            ->and($tests->count())->toBeGreaterThanOrEqual(8)->toBeLessThanOrEqual(15)
            ->and($tests->where('is_small', true)->count())->toBeGreaterThanOrEqual(5)
            ->and($tests->where('is_sample', true)->pluck('position')->all())->toBe([1, 2])
            ->and($tests->pluck('position')->all())->toBe(range(1, $tests->count()));
    });
});
