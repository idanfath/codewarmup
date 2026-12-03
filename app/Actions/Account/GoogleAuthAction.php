<?php

namespace App\Actions\Account;

use App\Models\User;
use App\Services\UserAvatarService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GoogleAuthAction
{
    public function __construct(
        private UserAvatarService $avatarService,
    ) {}

    public function findMatchingUser(string $googleId, string $email): ?User
    {
        $byGoogleId = User::where('google_id', $googleId)->first();

        if ($byGoogleId !== null) {
            return $byGoogleId;
        }

        $normalizedEmail = Str::lower(trim($email));

        return User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
    }

    /**
     * @param  array{google_id: string, name: string, email: string, avatar: ?string}  $profile
     * @return array{status: 'authenticated'|'banned'|'conflict', user: ?User}
     */
    public function authenticateExisting(User $user, array $profile, bool $setTermsIfMissing = false): array
    {
        if ($user->is_banned) {
            return [
                'status' => 'banned',
                'user' => null,
            ];
        }

        if ($user->google_id !== null && $user->google_id !== $profile['google_id']) {
            return [
                'status' => 'conflict',
                'user' => null,
            ];
        }

        $user = DB::transaction(function () use ($user, $profile, $setTermsIfMissing): User {
            $wasUnverified = false;

            if ($user->google_id === null) {
                $wasUnverified = $user->email_verified_at === null;
                $user->google_id = $profile['google_id'];
                $user->email_verified_at ??= now();

                // revoke prior password and sessions to mitigate unverified account pre-hijacking
                if ($wasUnverified) {
                    $user->password = null;
                    $user->remember_token = Str::random(60);
                }
            }

            if ($setTermsIfMissing && $user->terms_accepted_at === null) {
                $user->terms_accepted_at = now();
            }

            if ($user->isDirty()) {
                $user->save();
            }

            if ($wasUnverified) {
                DB::table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            return $user;
        });

        $this->importAvatarIfEligible($user, $profile['avatar'] ?? null);

        return [
            'status' => 'authenticated',
            'user' => $user,
        ];
    }

    /**
     * @param  array{google_id: string, name: string, email: string, avatar: ?string}  $profile
     */
    public function registerNew(array $profile): User
    {
        $normalizedEmail = Str::lower(trim($profile['email']));

        $user = DB::transaction(function () use ($profile, $normalizedEmail): User {
            return User::create([
                'name' => $profile['name'],
                'email' => $normalizedEmail,
                'google_id' => $profile['google_id'],
                'email_verified_at' => now(),
                'terms_accepted_at' => now(),
            ]);
        });

        $this->importAvatarIfEligible($user, $profile['avatar'] ?? null);

        return $user;
    }

    public function sanitizeAvatarUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);

        if ($trimmed === '' || ! str_starts_with(strtolower($trimmed), 'https://')) {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $host = parse_url($trimmed, PHP_URL_HOST);

        if ($scheme !== 'https' || ! is_string($host) || $host === '') {
            return null;
        }

        return $trimmed;
    }

    private function importAvatarIfEligible(User $user, ?string $avatarUrl): void
    {
        if ($user->avatar !== null && $user->avatar !== '') {
            return;
        }

        $safeAvatarUrl = $this->sanitizeAvatarUrl($avatarUrl);

        if ($safeAvatarUrl === null) {
            return;
        }

        $this->avatarService->importFromUrl($user, $safeAvatarUrl);
        $user->refresh();
    }
}
