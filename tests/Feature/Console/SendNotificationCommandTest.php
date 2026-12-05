<?php

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('with --title it sends without prompts, to user accounts by default', function () {
    $users = User::factory()->user()->count(2)->create();
    $admin = User::factory()->admin()->create();

    $this->artisan('notification:send', ['--title' => 'Server maintenance', '--body' => 'Jam 22.00', '--url' => '/dashboard'])
        ->assertSuccessful();

    $notification = Notification::sole();

    expect($notification->title)->toBe('Server maintenance')
        ->and($notification->recipients()->pluck('user_id')->sort()->values()->all())->toBe($users->pluck('id')->sort()->values()->all())
        ->and($notification->recipients()->where('user_id', $admin->id)->exists())->toBeFalse();
});

test('a body is required, emails must all belong to accounts and links must be in-app or https', function () {
    User::factory()->user()->create(['email' => 'ada@example.test']);

    $this->artisan('notification:send', ['--title' => 'Hai'])->assertFailed();

    $this->artisan('notification:send', ['--title' => 'Hai', '--body' => 'Halo', '--to' => 'ada@example.test, nobody@example.test'])
        ->expectsOutputToContain('No account for: nobody@example.test')
        ->assertFailed();

    $this->artisan('notification:send', ['--title' => 'Hai', '--body' => 'Halo', '--url' => 'http://evil.test'])
        ->assertFailed();

    expect(Notification::count())->toBe(0);

    $this->artisan('notification:send', ['--title' => 'Hai', '--body' => 'Halo', '--to' => 'ADA@example.test'])->assertSuccessful();
    expect(Notification::sole()->recipients()->count())->toBe(1);
});
