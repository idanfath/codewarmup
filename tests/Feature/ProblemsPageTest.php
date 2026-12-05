<?php

use App\Enums\GenerationStatus;
use App\Models\Attempt;
use App\Models\GenerationJob;
use App\Models\Problem;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('authenticated user can view the problems page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('app.problems.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/problems/index')
            ->has('problems', 0));
});

test('guests are redirected from the problems page', function () {
    $this->get(route('app.problems.index'))->assertRedirect(route('login'));
});

test('the style guide page is only registered in local environment', function () {
    $this->actingAs(User::factory()->create())
        ->get('/app/ui')
        ->assertNotFound();
});

test('the list shows only own problems, newest first, with their attempts', function () {
    $user = User::factory()->create();
    $older = Problem::factory()->for($user)->create(['title' => 'Lama', 'topics' => ['graph'], 'created_at' => now()->subDay()]);
    $newer = Problem::factory()->for($user)->create(['title' => 'Baru']);
    Problem::factory()->create(['title' => 'Milik orang lain']);

    Attempt::factory()->for($older)->passed(78)->create(['number' => 1]);
    Attempt::factory()->for($older)->create(['number' => 2]);
    $generation = GenerationJob::factory()->for($user)->create(['problem_id' => $newer->id, 'status' => GenerationStatus::Succeeded]);

    $this->actingAs($user)
        ->get(route('app.problems.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('problems', 2)
            ->where('problems.0.title', 'Baru')
            ->where('problems.0.attempts', [])
            ->where('problems.0.firstAttemptScore', null)
            ->where('problems.0.generationUrl', route('app.generations.show', $generation))
            ->where('problems.1.generationUrl', null)
            ->where('problems.1.title', 'Lama')
            ->where('problems.1.topic', 'graph')
            ->where('problems.1.difficulty', 'easy')
            ->where('problems.1.firstAttemptScore', 78)
            ->has('problems.1.attempts', 2)
            ->where('problems.1.attempts.0.status', 'passed')
            ->where('problems.1.attempts.1.status', 'running')
            ->where('problems.1.attempts.1.score', null)
            ->missing('problems.0.reference_solution')
            ->missing('problems.0.statement_md'));
});

test('owner can delete a problem with everything under it', function () {
    $user = User::factory()->create();
    $problem = Problem::factory()->for($user)->withTests()->create();
    Attempt::factory()->for($problem)->create();

    $this->actingAs($user)
        ->delete(route('app.problems.destroy', $problem))
        ->assertRedirect(route('app.problems.index'))
        ->assertSessionHas('success', 'Soal dihapus.');

    expect(Problem::query()->count())->toBe(0)
        ->and(TestCase::query()->count())->toBe(0)
        ->and(Attempt::query()->count())->toBe(0);
});

test('a user cannot delete someone else\'s problem', function () {
    $problem = Problem::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('app.problems.destroy', $problem))
        ->assertNotFound();

    expect($problem->fresh())->not->toBeNull();
});
