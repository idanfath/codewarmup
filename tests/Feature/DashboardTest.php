<?php

use App\Models\User;
use Carbon\CarbonImmutable;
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

test('today on the dashboard follows the user time zone', function () {
    // 23:30 in Jakarta is already the next day in Jayapura (UTC+9).
    $this->travelTo(CarbonImmutable::parse('2026-12-09 23:30', 'Asia/Jakarta'));

    $jakarta = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $jayapura = User::factory()->create(['timezone' => 'Asia/Jayapura']);
    $unknown = User::factory()->create(['timezone' => null]);

    $this->actingAs($jakarta)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.today', '2026-12-09'));

    $this->actingAs($jayapura)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.today', '2026-12-10'));

    $this->actingAs($unknown)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.today', '2026-12-09'));
});
