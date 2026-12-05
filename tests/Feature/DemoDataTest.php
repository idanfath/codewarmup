<?php

use App\Models\AiUsageLog;
use App\Models\Notification;
use App\Models\ReviewModerationCase;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('demo data fills the admin area and demo:clear removes all of it', function () {
    $admin = User::factory()->admin()->create();
    $realUser = User::factory()->create();

    $this->artisan('demo:seed')->assertSuccessful();

    $demoUsers = User::query()->where('email', 'like', '%@'.DemoSeeder::EMAIL_DOMAIN);
    expect($demoUsers->count())->toBe(16)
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
        ->and(AiUsageLog::query()->count())->toBe(0)
        ->and(Notification::query()->whereIn('title', DemoSeeder::NOTIFICATION_TITLES)->exists())->toBeFalse()
        ->and($realUser->fresh())->not->toBeNull()
        ->and($admin->fresh())->not->toBeNull();
});
