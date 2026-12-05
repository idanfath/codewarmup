<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('user seeder is repeatable and creates deterministic verified accounts', function () {
    $this->seed(UserSeeder::class);
    $this->seed(UserSeeder::class);

    $emails = ['admin@example.com', 'user@example.com'];

    expect(User::query()->whereIn('email', $emails)->count())->toBe(2);

    foreach ([
        'admin@example.com' => UserRole::Admin,
        'user@example.com' => UserRole::User,
    ] as $email => $role) {
        $user = User::query()->where('email', $email)->firstOrFail();

        expect($user->role)->toBe($role)
            ->and($user->email_verified_at)->not->toBeNull()
            ->and(Hash::check('password', $user->password))->toBeTrue();
    }
});
