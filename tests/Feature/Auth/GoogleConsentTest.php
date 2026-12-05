<?php

use App\Enums\UserRole;
use App\Jobs\SendMailJob;
use App\Models\User;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

function mockGoogleOAuthUser(array $overrides = [], ?array $raw = null): SocialiteUser
{
    $data = array_merge([
        'id' => 'google-user-1',
        'name' => 'Google Tester',
        'email' => 'tester@gmail.com',
        'avatar' => null,
    ], $overrides);

    $abstractUser = Mockery::mock(SocialiteUser::class);
    $abstractUser->shouldReceive('getId')->andReturn($data['id']);
    $abstractUser->shouldReceive('getName')->andReturn($data['name']);
    $abstractUser->shouldReceive('getEmail')->andReturn($data['email']);
    $abstractUser->shouldReceive('getAvatar')->andReturn($data['avatar']);

    if ($raw !== null) {
        $abstractUser->user = $raw;
    }

    return $abstractUser;
}

function fakeGoogleProvider(?SocialiteUser $user = null, ?Throwable $exception = null, string $redirectUrl = 'https://accounts.google.com/o/oauth2/auth'): void
{
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->andReturn(redirect($redirectUrl));

    if ($exception !== null) {
        $provider->shouldReceive('user')->andThrow($exception);
    } elseif ($user !== null) {
        $provider->shouldReceive('user')->andReturn($user);
    }

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
}

function tinyPngBytes(): string
{
    return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
}

function insertGoogleTestSession(string $id, int $userId): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);
}

test('google register rejects missing or unchecked terms on regular and inertia requests', function (mixed $termsValue, bool $inertia) {
    $payload = $termsValue === '__omit__' ? [] : ['terms' => $termsValue];
    $request = $this->from(route('register'));

    if ($inertia) {
        $request->withHeader('X-Inertia', 'true');
    }

    $response = $request->post(route('auth.google.register'), $payload);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'terms' => 'Setujui Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.',
        ])
        ->assertSessionHas('error', 'Setujui Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.')
        ->assertSessionMissing('auth.google.register_consent');
})->with([
    'missing regular' => ['__omit__', false],
    'false regular' => [false, false],
    'missing inertia' => ['__omit__', true],
    'false inertia' => [false, true],
]);

test('google register returns 409 X-Inertia-Location on inertia request and stores register consent session', function () {
    $oauthUrl = 'https://accounts.google.com/o/oauth2/auth?client_id=test';
    fakeGoogleProvider(redirectUrl: $oauthUrl);

    $response = $this->withHeader('X-Inertia', 'true')
        ->withSession([
            'auth.google.pending_user' => [
                'google_id' => 'stale-id',
                'name' => 'Stale',
                'email' => 'stale@gmail.com',
                'avatar' => null,
                'expires_at' => now()->addMinutes(5)->getTimestamp(),
            ],
        ])
        ->post(route('auth.google.register'), ['terms' => true]);

    $response->assertStatus(409)
        ->assertHeader('X-Inertia-Location', $oauthUrl)
        ->assertSessionMissing('auth.google.pending_user');

    $consent = session('auth.google.register_consent');
    expect($consent)->toBeArray()
        ->and($consent['accepted'] ?? null)->toBeTrue()
        ->and($consent['expires_at'] ?? null)->toBeInt();
});

test('google register callback creates user, persists terms_accepted_at, imports https avatar after commit, and regenerates session', function () {
    Queue::fake();
    Storage::fake('s3');

    $baselineTxLevel = DB::transactionLevel();
    Http::fake(function () use ($baselineTxLevel) {
        expect(DB::transactionLevel())->toBe($baselineTxLevel)
            ->and(User::where('email', 'newregister@gmail.com')->exists())->toBeTrue();

        return Http::response(tinyPngBytes(), 200, ['Content-Type' => 'image/png']);
    });

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-reg-1',
        'name' => 'New Google Register',
        'email' => '  NewRegister@Gmail.COM ',
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.png',
    ]));

    $this->post(route('auth.google.register'), ['terms' => true])->assertRedirect();

    $beforeSessionId = session()->getId();
    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('success', 'Daftar berhasil!')
        ->assertSessionMissing('auth.google.register_consent')
        ->assertSessionMissing('auth.google.pending_user');

    $user = User::where('email', 'newregister@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->google_id)->toBe('google-reg-1')
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->avatar)->not->toBeNull()
        ->and(session()->getId())->not->toBe($beforeSessionId);

    Storage::disk('s3')->assertExists($user->avatar);
    $this->assertAuthenticatedAs($user);
    Queue::assertNotPushed(SendMailJob::class);
});

test('direct GET /auth/google/redirect clears stale consent and prevents registration bypass', function () {
    Storage::fake('s3');
    Http::fake();

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-bypass-1',
        'name' => 'Bypass User',
        'email' => 'bypass@gmail.com',
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.png',
    ]));

    $redirectResponse = $this->withSession([
        'auth.google.register_consent' => [
            'accepted' => true,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ],
    ])->get(route('auth.google.redirect', ['intent' => 'register', 'terms' => '1']));

    $redirectResponse->assertRedirect('https://accounts.google.com/o/oauth2/auth')
        ->assertSessionMissing('auth.google.register_consent');

    $callbackResponse = $this->get(route('auth.google.callback'));

    $callbackResponse->assertRedirect(route('auth.google.consent'));
    expect(User::where('email', 'bypass@gmail.com')->exists())->toBeFalse();
    $this->assertGuest();
    Http::assertNothingSent();
    expect(Storage::disk('s3')->allFiles())->toBeEmpty();
});

test('expired register consent on callback redirects unregistered user to consent without creating user', function () {
    Http::fake();

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-expired-reg',
        'email' => 'expiredreg@gmail.com',
    ]));

    $response = $this->withSession([
        'auth.google.register_consent' => [
            'accepted' => true,
            'expires_at' => now()->subSecond()->getTimestamp(),
        ],
    ])->get(route('auth.google.callback'));

    $response->assertRedirect(route('auth.google.consent'));
    expect(User::where('email', 'expiredreg@gmail.com')->exists())->toBeFalse();
    $this->assertGuest();
});

test('google login authenticates legacy user without terms_accepted_at and preserves null terms_accepted_at', function () {
    $user = User::factory()->create([
        'email' => 'legacy@gmail.com',
        'google_id' => 'google-legacy-1',
        'terms_accepted_at' => null,
    ]);

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-legacy-1',
        'email' => 'legacy@gmail.com',
        'name' => $user->name,
    ]));

    $beforeSessionId = session()->getId();
    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('success', 'Login berhasil!');

    expect($user->fresh()->terms_accepted_at)->toBeNull()
        ->and(session()->getId())->not->toBe($beforeSessionId);
    $this->assertAuthenticatedAs($user);
});

test('google login links existing verified user matched by case-insensitive email without wiping password', function () {
    $user = User::factory()->create([
        'email' => 'verified@gmail.com',
        'google_id' => null,
        'terms_accepted_at' => null,
    ]);
    $originalPassword = $user->password;

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-link-verified',
        'email' => 'VERIFIED@Gmail.COM',
        'name' => $user->name,
    ]));

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('app.dashboard'));

    $user->refresh();
    expect($user->google_id)->toBe('google-link-verified')
        ->and($user->password)->toBe($originalPassword)
        ->and($user->terms_accepted_at)->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('google login links unverified user, wipes password, rotates remember token, and revokes prior sessions', function () {
    $unverifiedUser = User::factory()->unverified()->create([
        'email' => 'prehijack@gmail.com',
        'google_id' => null,
        'remember_token' => 'old-remember-token',
    ]);
    $otherUser = User::factory()->create();

    insertGoogleTestSession('victim-old-session', $unverifiedUser->id);
    insertGoogleTestSession('other-user-session', $otherUser->id);

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-unverified-link',
        'email' => 'prehijack@gmail.com',
    ]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('success', 'Login berhasil!');

    $unverifiedUser->refresh();
    expect($unverifiedUser->google_id)->toBe('google-unverified-link')
        ->and($unverifiedUser->email_verified_at)->not->toBeNull()
        ->and($unverifiedUser->password)->toBeNull()
        ->and($unverifiedUser->remember_token)->not->toBe('old-remember-token');

    $this->assertDatabaseMissing('sessions', ['id' => 'victim-old-session']);
    $this->assertDatabaseHas('sessions', ['id' => 'other-user-session']);
    $this->assertAuthenticatedAs($unverifiedUser);
});

test('google login rejects email matched user with conflicting google_id', function () {
    $user = User::factory()->create([
        'email' => 'conflict@gmail.com',
        'google_id' => 'google-original-id',
    ]);

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-attacker-id',
        'email' => 'conflict@gmail.com',
    ]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Email ini sudah terhubung dengan akun Google lain.');

    expect($user->fresh()->google_id)->toBe('google-original-id');
    $this->assertGuest();
});

test('google login rejects unverified google email claim without creating user', function (array $rawClaims) {
    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-unverified-claim',
        'email' => 'unverifiedclaim@gmail.com',
    ], $rawClaims));

    $this->withSession([
        'auth.google.register_consent' => [
            'accepted' => true,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
        ],
    ])->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Email Google-mu belum terverifikasi.')
        ->assertSessionMissing('auth.google.register_consent')
        ->assertSessionMissing('auth.google.pending_user');

    expect(User::where('email', 'unverifiedclaim@gmail.com')->exists())->toBeFalse();
    $this->assertGuest();
})->with([
    'email_verified false' => [['email_verified' => false]],
    'verified_email false' => [['verified_email' => false]],
]);

test('socialite failure cleans up sessions and flashes fixed error without leaking exception message', function () {
    fakeGoogleProvider(exception: new RuntimeException('secret internal oauth client failure'));

    $response = $this->withSession([
        'auth.google.register_consent' => [
            'accepted' => true,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
        ],
        'auth.google.pending_user' => [
            'google_id' => 'old',
            'name' => 'Old',
            'email' => 'old@gmail.com',
            'avatar' => null,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
        ],
    ])->get(route('auth.google.callback'));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Login Google gagal atau dibatalkan. Silakan coba lagi.')
        ->assertSessionMissing('auth.google.register_consent')
        ->assertSessionMissing('auth.google.pending_user');

    expect(session('error'))->not->toContain('secret internal oauth client failure');
    $this->assertGuest();
});

test('banned user is rejected before mutating google_id or importing avatar', function () {
    Http::fake();

    $bannedUser = User::factory()->banned()->create([
        'email' => 'bannedgoogle@gmail.com',
        'google_id' => null,
        'avatar' => null,
    ]);

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-banned-1',
        'email' => 'bannedgoogle@gmail.com',
        'avatar' => 'https://lh3.googleusercontent.com/a/banned.png',
    ]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Akunmu sudah dinonaktifkan.');

    $bannedUser->refresh();
    expect($bannedUser->google_id)->toBeNull()
        ->and($bannedUser->avatar)->toBeNull();

    Http::assertNothingSent();
    $this->assertGuest();
});

test('non-https avatar url is ignored during google auth', function () {
    Http::fake();

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-http-avatar',
        'email' => 'httpavatar@gmail.com',
        'avatar' => 'http://insecure.example.com/avatar.png',
    ]));

    $this->post(route('auth.google.register'), ['terms' => true])->assertRedirect();
    $this->get(route('auth.google.callback'))->assertRedirect(route('app.dashboard'));

    $user = User::where('email', 'httpavatar@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->avatar)->toBeNull();

    Http::assertNothingSent();
});

test('unregistered google login writes zero db rows or s3 files and redirects to consent', function () {
    Storage::fake('s3');
    Http::fake();

    fakeGoogleProvider(mockGoogleOAuthUser([
        'id' => 'google-pending-1',
        'name' => 'Pending User',
        'email' => 'Pending@Gmail.com',
        'avatar' => 'https://lh3.googleusercontent.com/a/pending.png',
    ]));

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('auth.google.consent'));
    expect(User::count())->toBe(0)
        ->and(Storage::disk('s3')->allFiles())->toBeEmpty()
        ->and(session('auth.google.pending_user'))->toMatchArray([
            'google_id' => 'google-pending-1',
            'name' => 'Pending User',
            'email' => 'pending@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/pending.png',
        ]);

    Http::assertNothingSent();
    $this->assertGuest();
});

test('consent page redirects to login when pending session is missing or expired', function (?array $pendingSession) {
    $request = $pendingSession !== null
        ? $this->withSession(['auth.google.pending_user' => $pendingSession])
        : $this;

    $response = $request->get(route('auth.google.consent'));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('error')
        ->assertSessionMissing('auth.google.pending_user');
})->with([
    'missing' => [null],
    'expired' => [[
        'google_id' => 'g-exp',
        'name' => 'Expired',
        'email' => 'expired@gmail.com',
        'avatar' => null,
        'expires_at' => 1000,
    ]],
    'non-int ttl' => [[
        'google_id' => 'g-bad',
        'name' => 'Bad',
        'email' => 'bad@gmail.com',
        'avatar' => null,
        'expires_at' => 'not-an-int',
    ]],
]);

test('consent page renders pendingUser without exposing google_id', function () {
    $this->withSession([
        'auth.google.pending_user' => [
            'google_id' => 'secret-google-id',
            'name' => 'Pending Display',
            'email' => 'pending@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/pending.png',
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ],
    ])->get(route('auth.google.consent'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/googleConsent')
            ->where('pendingUser.name', 'Pending Display')
            ->where('pendingUser.email', 'pending@gmail.com')
            ->where('pendingUser.avatar', 'https://lh3.googleusercontent.com/a/pending.png')
            ->missing('pendingUser.google_id')
            ->missing('pendingUser.expires_at'));
});

test('consent submit requires accepted terms and preserves pending session on validation failure', function () {
    $pending = [
        'google_id' => 'google-consent-err',
        'name' => 'Consent User',
        'email' => 'consenterr@gmail.com',
        'avatar' => null,
        'expires_at' => now()->addMinutes(10)->getTimestamp(),
    ];

    $response = $this->from(route('auth.google.consent'))
        ->withSession(['auth.google.pending_user' => $pending])
        ->post(route('auth.google.consent.submit'), ['terms' => false]);

    $response->assertRedirect(route('auth.google.consent'))
        ->assertSessionHasErrors([
            'terms' => 'Setujui Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.',
        ])
        ->assertSessionHas('auth.google.pending_user', $pending);

    expect(User::count())->toBe(0);
    $this->assertGuest();
});

test('consent submit rejects expired pending session even with accepted terms', function () {
    $response = $this->withSession([
        'auth.google.pending_user' => [
            'google_id' => 'google-consent-exp',
            'name' => 'Expired Consent',
            'email' => 'expiredconsent@gmail.com',
            'avatar' => null,
            'expires_at' => now()->subMinute()->getTimestamp(),
        ],
    ])->post(route('auth.google.consent.submit'), ['terms' => true]);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('error')
        ->assertSessionMissing('auth.google.pending_user');

    expect(User::count())->toBe(0);
    $this->assertGuest();
});

test('consent submit ignores tampered request body fields and creates user strictly from server session', function () {
    Queue::fake();
    Storage::fake('s3');

    $baselineTxLevel = DB::transactionLevel();
    Http::fake(function () use ($baselineTxLevel) {
        expect(DB::transactionLevel())->toBe($baselineTxLevel)
            ->and(User::where('email', 'sessionuser@gmail.com')->exists())->toBeTrue();

        return Http::response(tinyPngBytes(), 200, ['Content-Type' => 'image/png']);
    });

    $beforeSessionId = session()->getId();

    $response = $this->withSession([
        'auth.google.pending_user' => [
            'google_id' => 'google-session-id',
            'name' => 'Session User',
            'email' => 'sessionuser@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/session.png',
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ],
    ])->post(route('auth.google.consent.submit'), [
        'terms' => true,
        'email' => 'attacker@evil.com',
        'name' => 'Attacker Admin',
        'google_id' => 'attacker-google-id',
        'role' => 'admin',
        'is_banned' => false,
    ]);

    $response->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('success', 'Akun berhasil dibuat!')
        ->assertSessionMissing('auth.google.pending_user')
        ->assertSessionMissing('auth.google.register_consent');

    expect(User::where('email', 'attacker@evil.com')->exists())->toBeFalse();

    $user = User::where('email', 'sessionuser@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Session User')
        ->and($user->google_id)->toBe('google-session-id')
        ->and($user->role)->toBe(UserRole::User)
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->avatar)->not->toBeNull()
        ->and(session()->getId())->not->toBe($beforeSessionId);

    Storage::disk('s3')->assertExists($user->avatar);
    $this->assertAuthenticatedAs($user);
    Queue::assertNotPushed(SendMailJob::class);
});

test('consent submit authenticates existing concurrent user without duplicating account', function () {
    $existing = User::factory()->create([
        'email' => 'concurrent@gmail.com',
        'google_id' => 'google-concurrent-1',
        'terms_accepted_at' => null,
    ]);

    $response = $this->withSession([
        'auth.google.pending_user' => [
            'google_id' => 'google-concurrent-1',
            'name' => 'Concurrent User',
            'email' => 'concurrent@gmail.com',
            'avatar' => null,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ],
    ])->post(route('auth.google.consent.submit'), ['terms' => true]);

    $response->assertRedirect(route('app.dashboard'))
        ->assertSessionHas('success', 'Akun berhasil dibuat!');

    expect(User::where('email', 'concurrent@gmail.com')->count())->toBe(1)
        ->and($existing->fresh()->terms_accepted_at)->not->toBeNull();
    $this->assertAuthenticatedAs($existing);
});

test('consent submit handles cache lock timeout gracefully', function () {
    $lock = Mockery::mock(Lock::class);
    $lock->shouldReceive('block')->once()->andThrow(new LockTimeoutException('lock busy'));

    $cacheManager = Mockery::mock($this->app->make('cache'));
    $cacheManager->shouldReceive('lock')
        ->once()
        ->with('google-auth:google-lock-1', 10)
        ->andReturn($lock);
    Cache::swap($cacheManager);

    $response = $this->from(route('auth.google.consent'))
        ->withSession([
            'auth.google.pending_user' => [
                'google_id' => 'google-lock-1',
                'name' => 'Lock User',
                'email' => 'lock@gmail.com',
                'avatar' => null,
                'expires_at' => now()->addMinutes(10)->getTimestamp(),
            ],
        ])->post(route('auth.google.consent.submit'), ['terms' => true]);

    $response->assertRedirect(route('auth.google.consent'))
        ->assertSessionHas('error', 'Proses pendaftaran sedang sibuk. Silakan coba lagi.');

    expect(User::count())->toBe(0);
    $this->assertGuest();
});

test('consent cancel clears google session keys without db or s3 writes', function () {
    Storage::fake('s3');
    Http::fake();

    $response = $this->withSession([
        'auth.google.pending_user' => [
            'google_id' => 'google-cancel-1',
            'name' => 'Cancel User',
            'email' => 'cancel@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/cancel.png',
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ],
        'auth.google.register_consent' => [
            'accepted' => true,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ],
    ])->post(route('auth.google.consent.cancel'));

    $response->assertRedirect(route('login'))
        ->assertSessionHas('message', 'Pendaftaran dengan Google dibatalkan.')
        ->assertSessionMissing('auth.google.pending_user')
        ->assertSessionMissing('auth.google.register_consent');

    expect(User::count())->toBe(0)
        ->and(Storage::disk('s3')->allFiles())->toBeEmpty();
    Http::assertNothingSent();
    $this->assertGuest();
});

test('guest middleware blocks authenticated users from google register and consent endpoints', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('auth.google.register'), ['terms' => true])
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->get(route('auth.google.consent'))
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->post(route('auth.google.consent.submit'), ['terms' => true])
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->post(route('auth.google.consent.cancel'))
        ->assertRedirect(route('home'));
});
