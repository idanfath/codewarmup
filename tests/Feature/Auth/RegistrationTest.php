<?php

use App\Enums\UserRole;
use App\Jobs\SendMailJob;
use App\Models\NotificationRecipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

test('normal signup requires accepting terms with indonesian validation message', function (mixed $termsValue) {
    Queue::fake();

    $payload = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ];

    if ($termsValue !== '__omit__') {
        $payload['terms'] = $termsValue;
    }

    $response = $this->from(route('register'))->post(route('register.submit'), $payload);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'terms' => 'Setujui Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.',
        ])
        ->assertSessionHas('error', 'Daftar gagal. Cek lagi data yang kamu isi.');

    expect(User::where('email', 'john@example.com')->exists())->toBeFalse();
    $this->assertGuest();
    Queue::assertNothingPushed();
})->with([
    'missing' => '__omit__',
    'false' => false,
    'zero' => '0',
]);

test('normal signup normalizes mixed-case email, persists terms_accepted_at, regenerates session, and dispatches verification email', function () {
    Queue::fake();

    $initialSessionId = $this->app['session']->getId();

    $response = $this->post(route('register.submit'), [
        'name' => 'John Doe',
        'email' => '  John.Doe@Example.COM  ',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms' => true,
    ]);

    $response->assertRedirect();

    $user = User::where('email', 'john.doe@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::User)
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(session()->getId())->not->toBe($initialSessionId);

    $this->assertAuthenticatedAs($user);

    Queue::assertPushed(SendMailJob::class, fn (SendMailJob $job): bool => $job->to === 'john.doe@example.com');
});

test('normal signup rejects duplicate email case-insensitively', function () {
    Queue::fake();
    User::factory()->create(['email' => 'john@example.com']);

    $response = $this->from(route('register'))->post(route('register.submit'), [
        'name' => 'John Clone',
        'email' => 'JOHN@Example.COM',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms' => true,
    ]);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');

    expect(User::count())->toBe(1);
    $this->assertGuest();
    Queue::assertNothingPushed();
});

test('new google signup from register consent creates user, persists terms_accepted_at, and skips email verification', function () {
    Queue::fake();

    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')->andReturn('google-12345');
    $abstractUser->shouldReceive('getName')->andReturn('Google User');
    $abstractUser->shouldReceive('getEmail')->andReturn('googleuser@gmail.com');
    $abstractUser->shouldReceive('getAvatar')->andReturn(null);

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
    $provider->shouldReceive('user')->andReturn($abstractUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    $this->post(route('auth.google.register'), ['terms' => true])->assertRedirect();

    $response = $this->get(route('auth.google.callback'));
    $response->assertRedirect();

    $user = User::where('email', 'googleuser@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::User)
        ->and($user->google_id)->toBe('google-12345')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->terms_accepted_at)->not->toBeNull();

    $this->assertAuthenticatedAs($user);
    Queue::assertNotPushed(SendMailJob::class);
});

test('returning google login authenticates user without creating new notifications', function () {
    $existingUser = User::factory()->create([
        'email' => 'returning@gmail.com',
        'google_id' => 'google-67890',
        'email_verified_at' => now(),
    ]);

    $initialNotificationCount = NotificationRecipient::where('user_id', $existingUser->id)->count();

    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')->andReturn('google-67890');
    $abstractUser->shouldReceive('getName')->andReturn($existingUser->name);
    $abstractUser->shouldReceive('getEmail')->andReturn($existingUser->email);
    $abstractUser->shouldReceive('getAvatar')->andReturn(null);

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    $response = $this->get(route('auth.google.callback'));
    $response->assertRedirect();

    $this->assertAuthenticatedAs($existingUser);

    $newNotificationCount = NotificationRecipient::where('user_id', $existingUser->id)->count();
    expect($newNotificationCount)->toBe($initialNotificationCount);
});

test('direct user creation does not trigger notifications or email side effects', function () {
    Queue::fake();

    $user = User::create([
        'name' => 'Direct User',
        'email' => 'direct@domain.com',
        'password' => bcrypt('password'),
    ]);

    expect($user->exists)->toBeTrue();
    Queue::assertNothingPushed();
    expect(NotificationRecipient::where('user_id', $user->id)->count())->toBe(0);
});
