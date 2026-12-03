<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('login without remember does not set a remember cookie', function () {
    $user = User::factory()->create(['remember_token' => null]);

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('app.dashboard'))
        ->assertCookieMissing(Auth::guard()->getRecallerName());
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->remember_token)->toBeNull();
});

test('login with remember keeps the user signed in', function () {
    $user = User::factory()->create(['remember_token' => null]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('app.dashboard'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->remember_token)->not->toBeNull();
    $response->assertCookie(Auth::guard()->getRecallerName());
});

test('register page shares the active password rules', function () {
    $this->get(route('register'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/register')
            ->where('passwordRules.min', 8));
});

test('signup works without a password confirmation field', function () {
    Queue::fake();

    $this->post(route('register.submit'), [
        'name' => 'Raka Saputra',
        'email' => 'raka@example.com',
        'password' => 'Password123!',
        'terms' => '1',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'raka@example.com')->exists())->toBeTrue();
});
