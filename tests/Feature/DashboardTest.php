<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('a new user sees the real-mode dashboard', function () {
    $user = User::factory()->create(['name' => 'Raka Saputra']);

    $this->actingAs($user)
        ->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/dashboard')
            ->where('dashboard.firstName', 'Raka')
            ->where('dashboard.streak.current', 0)
            ->where('dashboard.streak.todayDone', false)
            ->has('dashboard.streak.week', 7)
            ->where('dashboard.stats.solved', 0)
            ->where('dashboard.stats.averageScore', null)
            ->where('dashboard.continueAttempt', null)
            ->where('dashboard.recentProblems', []));
});

test('the demo flag is ignored outside local', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.dashboard', ['demo' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.streak.current', 0)
            ->where('dashboard.continueAttempt', null));
});

test('demo mode returns the sample data when local', function () {
    $this->app['env'] = 'local';
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.dashboard', ['demo' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.streak.current', 5)
            ->where('dashboard.stats.solved', 12)
            ->has('dashboard.recentProblems', 3));
});
