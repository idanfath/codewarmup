<?php

namespace Database\Seeders;

use App\Models\Problem;
use App\Models\User;
use Database\Seeders\Problems\CountVowels;
use Database\Seeders\Problems\GridShortestPathCount;
use Database\Seeders\Problems\LargestGap;
use Database\Seeders\Problems\LongestSubarraySumAtMostS;
use Database\Seeders\Problems\PairSum;
use Database\Seeders\Problems\PalindromeCheck;
use Database\Seeders\Problems\RangeSumQueries;
use Database\Seeders\Problems\SeedProblem;
use Database\Seeders\Problems\StairWays;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Hand-written problems for the seeded test accounts, so the attempt flow can
 * be built and tested before the AI generator exists. Repeatable: running it
 * again updates the problems and replaces their test cases.
 */
class ProblemSeeder extends Seeder
{
    public const OWNERS = ['user@example.com'];

    /**
     * @return list<SeedProblem>
     */
    public static function problems(): array
    {
        return [
            new LargestGap,
            new CountVowels,
            new StairWays,
            new PairSum,
            new PalindromeCheck,
            new RangeSumQueries,
            new LongestSubarraySumAtMostS,
            new GridShortestPathCount,
        ];
    }

    public function run(): void
    {
        $owners = User::query()->whereIn('email', self::OWNERS)->get();

        foreach ($owners as $owner) {
            foreach (self::problems() as $seed) {
                $this->seedFor($owner, $seed);
            }
        }

        $this->command?->info('Seeded problems: '.count(self::problems()).' for '.$owners->count().' users');
    }

    private function seedFor(User $owner, SeedProblem $seed): void
    {
        DB::transaction(function () use ($owner, $seed) {
            $attributes = $seed->attributes();

            $problem = Problem::query()->updateOrCreate(
                ['user_id' => $owner->id, 'title' => $attributes['title']],
                $attributes,
            );

            $problem->testCases()->delete();
            $problem->testCases()->createMany(array_map(
                fn (array $case, int $i) => $case + ['position' => $i + 1],
                $seed->testCases(),
                array_keys($seed->testCases()),
            ));
        });
    }
}
