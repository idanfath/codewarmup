<?php

use App\Enums\AttemptStatus;
use App\Models\AiUsageLog;
use App\Models\Notification;
use App\Models\ReviewModerationCase;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('demo data fills the admin area and demo:clear removes all of it', function () {
    $admin = User::factory()->admin()->create();
    $realUser = User::factory()->create();

    $this->artisan('demo:seed')->assertSuccessful();

    $demoUsers = User::query()->where('email', 'like', '%@'.DemoSeeder::EMAIL_DOMAIN);
    $jury = User::query()->where('email', DemoSeeder::JURY_EMAIL)->firstOrFail();
    expect($demoUsers->count())->toBe(16)
        ->and($jury->isTester())->toBeTrue()
        ->and($jury->attempts()->count())->toBeGreaterThan(3)
        ->and($jury->attempts()->where('status', AttemptStatus::Running)->exists())->toBeFalse()
        ->and(User::query()->where('email', DemoSeeder::JURY_ADMIN_EMAIL)->firstOrFail()->isAdmin())->toBeTrue()
        ->and(AiUsageLog::query()->whereIn('user_id', $demoUsers->pluck('id'))->count())->toBeGreaterThan(100)
        ->and(ReviewModerationCase::query()->count())->toBe(3)
        ->and(AiUsageLog::query()->where('created_at', '>', now())->exists())->toBeFalse();

    foreach (['admin.dashboard', 'admin.usage', 'admin.users.index', 'admin.moderation.index'] as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk();
    }

    $this->flushSession();
    $this->actingAs(User::query()->where('email', 'alya@'.DemoSeeder::EMAIL_DOMAIN)->firstOrFail())->get(route('app.dashboard'))->assertOk();

    $this->artisan('demo:clear')->assertSuccessful();

    expect(User::query()->where('email', 'like', '%@'.DemoSeeder::EMAIL_DOMAIN)->exists())->toBeFalse()
        ->and(User::query()->whereIn('email', [DemoSeeder::JURY_EMAIL, DemoSeeder::JURY_ADMIN_EMAIL])->exists())->toBeFalse()
        ->and(AiUsageLog::query()->count())->toBe(0)
        ->and(Notification::query()->whereIn('title', DemoSeeder::NOTIFICATION_TITLES)->exists())->toBeFalse()
        ->and($realUser->fresh())->not->toBeNull()
        ->and($admin->fresh())->not->toBeNull();
});

test('outside local, demo accounts get passwords nobody can guess and the test accounts are not seeded', function () {
    app()['env'] = 'production';
    config(['demo.jury_password' => 'juri-dari-env']);

    $this->seed(DatabaseSeeder::class);
    expect(User::query()->count())->toBe(0);

    $this->artisan('demo:seed')->assertSuccessful();

    $jury = User::query()->where('email', DemoSeeder::JURY_EMAIL)->firstOrFail();
    $juryAdmin = User::query()->where('email', DemoSeeder::JURY_ADMIN_EMAIL)->firstOrFail();
    $persona = User::query()->where('email', 'alya@'.DemoSeeder::EMAIL_DOMAIN)->firstOrFail();

    expect(Hash::check('juri-dari-env', $jury->password))->toBeTrue()
        ->and(Hash::check('password', $juryAdmin->password))->toBeFalse()
        ->and(Hash::check('password', $persona->password))->toBeFalse();
});
