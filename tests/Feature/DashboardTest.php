<?php

use App\Models\Attempt;
use App\Models\Problem;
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

test('the dashboard shows real attempts: streak, week, stats, Lanjutkan and recent problems', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00', 'Asia/Jakarta')); // a Wednesday
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'current_streak' => 3, 'last_streak_date' => '2026-12-08']);

    $solved = Problem::factory()->withTests(3)->for($user)->create(['title' => 'Lama']);
    Attempt::factory()->for($solved)->passed(90)->create(['finished_at' => CarbonImmutable::parse('2026-12-08 21:00', 'Asia/Jakarta')]);
    Attempt::factory()->for($solved)->gaveUp(20)->create(['number' => 2, 'finished_at' => CarbonImmutable::parse('2026-12-07 09:00', 'Asia/Jakarta')]);

    $open = Problem::factory()->withTests(3)->for($user)->create(['title' => 'Baru']);
    $running = Attempt::factory()->for($open)->create(['started_at' => now()->addMinute()]);

    $this->actingAs($user)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.streak.current', 3)
            ->where('dashboard.streak.todayDone', false)
            ->where('dashboard.streak.week.0.status', 'done')
            ->where('dashboard.streak.week.1.status', 'done')
            ->where('dashboard.streak.week.2.status', 'today')
            ->where('dashboard.stats.solved', 1)
            ->where('dashboard.stats.averageScore', 55)
            ->where('dashboard.continueAttempt.title', 'Baru')
            ->where('dashboard.continueAttempt.tests', ['pending', 'pending', 'pending'])
            ->where('dashboard.continueAttempt.url', route('app.attempts.show', $running))
            ->where('dashboard.recentProblems.0.title', 'Baru')
            ->where('dashboard.recentProblems.1.status', 'gave_up')
            ->where('dashboard.recentProblems.1.attemptCount', 2));
});

test('a streak with a missed day shows as zero', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00', 'Asia/Jakarta'));
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'current_streak' => 7, 'last_streak_date' => '2026-12-07']);

    $this->actingAs($user)->get(route('app.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.streak.current', 0));
});
