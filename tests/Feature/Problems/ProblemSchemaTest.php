<?php

use App\Enums\AttemptStatus;
use App\Models\Attempt;
use App\Models\HintEvent;
use App\Models\Problem;
use App\Models\Snapshot;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('a user can have only one running attempt at a time', function () {
    $user = User::factory()->create();
    $first = Problem::factory()->for($user)->create();
    $second = Problem::factory()->for($user)->create();

    Attempt::factory()->for($first)->create();

    expect(fn () => Attempt::factory()->for($second)->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

test('finished attempts do not block a new running one', function () {
    $problem = Problem::factory()->create();

    Attempt::factory()->for($problem)->passed()->create(['number' => 1]);
    Attempt::factory()->for($problem)->gaveUp()->create(['number' => 2]);
    $running = Attempt::factory()->for($problem)->create(['number' => 3]);

    expect($running->fresh()->status)->toBe(AttemptStatus::Running);
});

test('finishing a running attempt frees the slot', function () {
    $user = User::factory()->create();
    $attempt = Attempt::factory()->for(Problem::factory()->for($user))->create();

    $attempt->update(['status' => AttemptStatus::Passed, 'finished_at' => now()]);

    Attempt::factory()->for(Problem::factory()->for($user))->create();

    expect($user->attempts()->running()->count())->toBe(1);
});

test('different users can each have a running attempt', function () {
    Attempt::factory()->create();
    Attempt::factory()->create();

    expect(Attempt::query()->running()->count())->toBe(2);
});

test('attempt numbers are unique per problem', function () {
    $problem = Problem::factory()->create();
    Attempt::factory()->for($problem)->passed()->create(['number' => 1]);

    expect(fn () => Attempt::factory()->for($problem)->create(['number' => 1]))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('deleting a problem deletes its tests, attempts, snapshots and hint events', function () {
    $problem = Problem::factory()->withTests()->create();
    $attempt = Attempt::factory()->for($problem)->create();
    $attempt->snapshots()->create([
        'number' => 1, 'language' => 'python', 'code' => 'print(1)', 'code_hash' => Snapshot::hashCode('print(1)'),
        'passed_tests' => 0, 'total_tests' => 4, 'test_results' => [],
    ]);
    $attempt->hintEvents()->create(['level' => 1, 'after_submits' => 1]);

    $problem->delete();

    expect(TestCase::query()->count())->toBe(0)
        ->and(Attempt::query()->count())->toBe(0)
        ->and(Snapshot::query()->count())->toBe(0)
        ->and(HintEvent::query()->count())->toBe(0);
});

test('deleting a user deletes their problems and attempts', function () {
    $attempt = Attempt::factory()->create();

    $attempt->user->delete();

    expect(Problem::query()->count())->toBe(0)
        ->and(Attempt::query()->count())->toBe(0);
});

test('solutions are never serialized', function () {
    $problem = Problem::factory()->create(['brute_force_solution' => 'print(0)']);

    expect($problem->toArray())
        ->not->toHaveKey('reference_solution')
        ->not->toHaveKey('brute_force_solution');
});

test('code hash ignores trailing spaces and trailing blank lines only', function () {
    $hash = Snapshot::hashCode("print(1)\nprint(2)");

    expect(Snapshot::hashCode("print(1)   \r\nprint(2)\n\n\n"))->toBe($hash)
        ->and(Snapshot::hashCode("print(1)\n\nprint(2)"))->not->toBe($hash)
        ->and(Snapshot::hashCode("  print(1)\nprint(2)"))->not->toBe($hash);
});
