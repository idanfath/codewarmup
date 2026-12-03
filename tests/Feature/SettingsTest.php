<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(LazilyRefreshDatabase::class);

test('the settings page exposes profile and security props', function () {
    $user = User::factory()->create(['password_changed_at' => now()->subMonths(2)]);

    $this->actingAs($user)
        ->get(route('app.settings'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/settings')
            ->where('profile.name', $user->name)
            ->where('profile.email', $user->email)
            ->where('profile.has_custom_avatar', false)
            ->where('security.has_password', true)
            ->where('security.google_linked', false)
            ->whereType('security.password_changed_at', 'string'));
});

test('a passwordless user is flagged on the settings page', function () {
    $user = User::factory()->withoutPassword()->create(['google_id' => 'g-1']);

    $this->actingAs($user)
        ->get(route('app.settings'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('security.has_password', false)
            ->where('security.password_changed_at', null)
            ->where('security.google_linked', true));
});

test('old profile and account urls redirect to settings', function (string $route) {
    $this->actingAs(User::factory()->create())
        ->get(route($route))
        ->assertRedirect(route('app.settings'));
})->with(['app.profile', 'app.account']);

test('the public profile page still renders', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('app.profile.show', $user))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/user/profile')
            ->where('is_owner', true));
});

test('a user can update their name', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('app.profile.update'), ['name' => 'Nama Baru'])
        ->assertRedirect(route('app.settings'));

    expect($user->fresh()->name)->toBe('Nama Baru');
});

test('date of birth is no longer part of the profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('app.profile.update'), ['name' => 'Tanpa Tanggal'])
        ->assertSessionDoesntHaveErrors();

    expect(Schema::hasColumn('users', 'date_of_birth'))->toBeFalse();
});

test('changing the password stamps password_changed_at', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('app.account.password'), [
            'current_password' => 'password',
            'password' => 'Sandi-Baru-123',
            'password_confirmation' => 'Sandi-Baru-123',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->password_changed_at)->not->toBeNull();
});

test('a user can delete their account with the right password', function () {
    Storage::fake('s3');
    $user = User::factory()->create(['avatar' => 'avatars/me.jpg']);
    Storage::disk('s3')->put('avatars/me.jpg', 'x');

    $this->actingAs($user)
        ->delete(route('app.settings.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'))
        ->assertSessionHas('success', 'Akun kamu sudah dihapus.');

    expect(User::find($user->id))->toBeNull();
    Storage::disk('s3')->assertMissing('avatars/me.jpg');
    $this->assertGuest();
});

test('deleting the account with a wrong password fails', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->delete(route('app.settings.destroy'), ['password' => 'salah'])
        ->assertSessionHasErrors('password');

    expect(User::find($user->id))->not->toBeNull();
});

test('a passwordless user must type HAPUS to delete', function () {
    $user = User::factory()->withoutPassword()->create();

    $this->actingAs($user)
        ->delete(route('app.settings.destroy'), ['confirmation' => 'hapus'])
        ->assertSessionHasErrors('confirmation');

    expect(User::find($user->id))->not->toBeNull();

    $this->actingAs($user)
        ->delete(route('app.settings.destroy'), ['confirmation' => 'HAPUS'])
        ->assertRedirect(route('home'));

    expect(User::find($user->id))->toBeNull();
});

test('changing the password rotates the remember token and keeps this session', function () {
    $user = User::factory()->create(['remember_token' => 'old-token']);

    $this->actingAs($user)
        ->put(route('app.account.password'), [
            'current_password' => 'password',
            'password' => 'Sandi-Baru-123',
            'password_confirmation' => 'Sandi-Baru-123',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->remember_token)->not->toBe('old-token');

    $this->get(route('app.settings'))->assertOk();
    $this->assertAuthenticatedAs($user->fresh());
});
