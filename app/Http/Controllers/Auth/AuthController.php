<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Account\GoogleAuthAction;
use App\Actions\Account\RegisterUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptTermsRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthController extends Controller
{
    private const string GOOGLE_REGISTER_CONSENT_SESSION_KEY = 'auth.google.register_consent';

    private const string GOOGLE_PENDING_USER_SESSION_KEY = 'auth.google.pending_user';

    private const int GOOGLE_SESSION_TTL_SECONDS = 900;

    public function showLoginForm(): InertiaResponse
    {
        return inertia('auth/login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->is_banned) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->with('error', 'Akun Anda telah dinonaktifkan.');
            }

            $this->forgetGoogleSessions($request);
            $request->session()->regenerate();

            return $this->redirectAfterLogin(Auth::user())->with('success', 'Login berhasil!');
        }

        return back()->with('error', 'Email atau password salah');
    }

    public function showRegistrationForm(): InertiaResponse
    {
        return inertia('auth/register', [
            'passwordRules' => $this->passwordRules(),
        ]);
    }

    public function register(RegisterRequest $request, RegisterUserAction $registerUser): RedirectResponse
    {
        $user = $registerUser->execute($request->validated());

        Auth::login($user);
        $this->forgetGoogleSessions($request);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user)->with('success', 'Daftar berhasil!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Logout berhasil!');
    }

    protected function redirectAfterLogin(User $user)
    {
        if (! $user->hasVerifiedEmail()) {
            return redirect()->signedRoute('verification.notice', ['user' => $user->id]);
        }

        return redirect()->intended(route('app.dashboard'));
    }

    public function showVerificationNotice(User $user)
    {
        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        return inertia('auth/verificationNotice', ['id' => $user->id]);
    }

    public function verify(Request $request, User $user)
    {
        if ($user->hasVerifiedEmail()) {
            if (Auth::check()) {
                return redirect()->route('app.dashboard')->with('success', 'Email kamu sudah diverifikasi.');
            } else {
                return redirect()->route('login')->with('success', 'Email kamu sudah diverifikasi. Silakan login.');
            }
        }

        $user->markEmailAsVerified();

        Auth::login($user);

        // return redirect()->route('app.dashboard')->with('success', 'Email terverifikasi!');
        // nah we dont log the user and just ask them to relog
        return redirect()->route('login')->with('success', 'Email terverifikasi! Silakan login untuk melanjutkan.');
    }

    public function resendVerification(Request $request)
    {
        $user = Auth::user();

        logger()->info("Resending verification email to user ID {$user->id} ({$user->email})");

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Link verifikasi telah dikirim.');
    }

    public function showForgotForm()
    {
        return inertia('auth/forgotPassword');
    }

    public function submitForgot(ForgotPasswordRequest $request)
    {
        Password::sendResetLink($request->only('email'));

        return back()->with('success', 'Link reset password telah dikirim.');
    }

    public function showResetForm(Request $request, string $token)
    {
        return inertia('auth/passwordReset', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
            'passwordRules' => $this->passwordRules(),
        ]);
    }

    public function submitReset(ResetPasswordRequest $request)
    {
        $validated = $request->validated();
        $resetUser = null;

        $status = Password::reset(
            [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'token' => $validated['token'],
            ],
            function (User $user, string $password) use (&$resetUser, $request): void {
                $user->forceFill([
                    'password' => $password,
                    'password_changed_at' => now(),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                DB::table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();

                Auth::login($user);
                $request->session()->regenerate();
                $resetUser = $user;
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->with('error', 'Gagal mereset password.');
        }

        return $this->redirectAfterLogin($resetUser)->with('success', 'Password berhasil direset!');
    }

    public function redirectToGoogle(Request $request): SymfonyResponse
    {
        $this->forgetGoogleSessions($request);

        return Socialite::driver('google')->redirect();
    }

    public function redirectToGoogleFromRegister(AcceptTermsRequest $request): SymfonyResponse
    {
        $request->session()->forget(self::GOOGLE_PENDING_USER_SESSION_KEY);
        $request->session()->put(self::GOOGLE_REGISTER_CONSENT_SESSION_KEY, [
            'accepted' => true,
            'expires_at' => now()->addSeconds(self::GOOGLE_SESSION_TTL_SECONDS)->getTimestamp(),
        ]);

        return Inertia::location(Socialite::driver('google')->redirect());
    }

    public function handleGoogleCallback(Request $request, GoogleAuthAction $googleAuth): RedirectResponse
    {
        $hasRegisterConsent = $this->hasValidRegisterConsent(
            $request->session()->pull(self::GOOGLE_REGISTER_CONSENT_SESSION_KEY)
        );

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            logger()->warning('Google OAuth callback failed', [
                'exception' => $e::class,
            ]);
            $this->forgetGoogleSessions($request);

            return redirect()->route('login')
                ->with('error', 'Login Google gagal atau dibatalkan. Silakan coba lagi.');
        }

        // inspect property directly so mocks without getRaw() remain compatible
        $rawUser = property_exists($googleUser, 'user') && is_array($googleUser->user)
            ? $googleUser->user
            : [];

        if (
            (array_key_exists('email_verified', $rawUser) && ! filter_var($rawUser['email_verified'], FILTER_VALIDATE_BOOLEAN))
            || (array_key_exists('verified_email', $rawUser) && ! filter_var($rawUser['verified_email'], FILTER_VALIDATE_BOOLEAN))
        ) {
            $this->forgetGoogleSessions($request);

            return redirect()->route('login')
                ->with('error', 'Email Google Anda belum terverifikasi.');
        }

        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));

        if ($googleId === '' || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->forgetGoogleSessions($request);

            return redirect()->route('login')
                ->with('error', 'Data akun Google tidak valid.');
        }

        $rawName = trim((string) $googleUser->getName());
        $profile = [
            'google_id' => $googleId,
            'name' => $rawName !== '' ? $rawName : $email,
            'email' => $email,
            'avatar' => $googleAuth->sanitizeAvatarUrl($googleUser->getAvatar()),
        ];

        $existingUser = $googleAuth->findMatchingUser($googleId, $email);

        if ($existingUser !== null) {
            $result = $googleAuth->authenticateExisting(
                $existingUser,
                $profile,
                setTermsIfMissing: $hasRegisterConsent,
            );

            return $this->finishExistingGoogleAuth($request, $result, 'Login berhasil!');
        }

        if ($hasRegisterConsent) {
            return $this->completeGoogleRegistration(
                $request,
                $googleAuth,
                $profile,
                'Daftar berhasil!',
                clearOnLockTimeout: true,
            );
        }

        $request->session()->put(self::GOOGLE_PENDING_USER_SESSION_KEY, [
            'google_id' => $profile['google_id'],
            'name' => $profile['name'],
            'email' => $profile['email'],
            'avatar' => $profile['avatar'],
            'expires_at' => now()->addSeconds(self::GOOGLE_SESSION_TTL_SECONDS)->getTimestamp(),
        ]);

        return redirect()->route('auth.google.consent');
    }

    public function showGoogleConsent(Request $request): InertiaResponse|RedirectResponse
    {
        $pending = $this->getValidPendingGoogleUser($request);

        if ($pending === null) {
            return redirect()->route('login')
                ->with('error', 'Sesi pendaftaran Google tidak ditemukan atau telah kedaluwarsa. Silakan ulangi.');
        }

        return inertia('auth/googleConsent', [
            'pendingUser' => [
                'name' => $pending['name'],
                'email' => $pending['email'],
                'avatar' => $pending['avatar'],
            ],
        ]);
    }

    public function completeGoogleConsent(AcceptTermsRequest $request, GoogleAuthAction $googleAuth): RedirectResponse
    {
        $pending = $this->getValidPendingGoogleUser($request);

        if ($pending === null) {
            return redirect()->route('login')
                ->with('error', 'Sesi pendaftaran Google telah kedaluwarsa. Silakan ulangi.');
        }

        $profile = [
            'google_id' => $pending['google_id'],
            'name' => $pending['name'],
            'email' => $pending['email'],
            'avatar' => $googleAuth->sanitizeAvatarUrl($pending['avatar']),
        ];

        return $this->completeGoogleRegistration(
            $request,
            $googleAuth,
            $profile,
            'Akun berhasil dibuat!',
            clearOnLockTimeout: false,
        );
    }

    public function cancelGoogleConsent(Request $request): RedirectResponse
    {
        $this->forgetGoogleSessions($request);

        return redirect()->route('login')
            ->with('message', 'Pendaftaran dengan Google dibatalkan.');
    }

    /**
     * @param  array{google_id: string, name: string, email: string, avatar: ?string}  $profile
     */
    private function completeGoogleRegistration(
        Request $request,
        GoogleAuthAction $googleAuth,
        array $profile,
        string $createdMessage,
        bool $clearOnLockTimeout,
    ): RedirectResponse {
        try {
            $outcome = Cache::lock('google-auth:'.$profile['google_id'], 10)->block(5, function () use ($googleAuth, $profile): array {
                $existingUser = $googleAuth->findMatchingUser($profile['google_id'], $profile['email']);

                if ($existingUser !== null) {
                    return $googleAuth->authenticateExisting($existingUser, $profile, setTermsIfMissing: true);
                }

                return [
                    'status' => 'created',
                    'user' => $googleAuth->registerNew($profile),
                ];
            });
        } catch (LockTimeoutException) {
            if ($clearOnLockTimeout) {
                $this->forgetGoogleSessions($request);

                return redirect()->route('login')
                    ->with('error', 'Proses pendaftaran sedang sibuk. Silakan coba lagi.');
            }

            return back()->with('error', 'Proses pendaftaran sedang sibuk. Silakan coba lagi.');
        }

        if ($outcome['status'] !== 'created') {
            return $this->finishExistingGoogleAuth($request, $outcome, $createdMessage);
        }

        $user = $outcome['user'];
        Auth::login($user);
        $this->forgetGoogleSessions($request);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user)->with('success', $createdMessage);
    }

    /**
     * @param  array{status: string, user: ?User}  $result
     */
    private function finishExistingGoogleAuth(Request $request, array $result, string $successMessage): RedirectResponse
    {
        if ($result['status'] === 'banned') {
            $this->forgetGoogleSessions($request);

            return redirect()->route('login')
                ->with('error', 'Akun Anda telah dinonaktifkan.');
        }

        if ($result['status'] === 'conflict') {
            $this->forgetGoogleSessions($request);

            return redirect()->route('login')
                ->with('error', 'Email ini sudah terhubung dengan akun Google lain.');
        }

        $user = $result['user'];

        Auth::login($user);
        $this->forgetGoogleSessions($request);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user)->with('success', $successMessage);
    }

    private function forgetGoogleSessions(Request $request): void
    {
        $request->session()->forget([
            self::GOOGLE_REGISTER_CONSENT_SESSION_KEY,
            self::GOOGLE_PENDING_USER_SESSION_KEY,
        ]);
    }

    private function hasValidRegisterConsent(mixed $consent): bool
    {
        if (! is_array($consent)) {
            return false;
        }

        if (($consent['accepted'] ?? false) !== true) {
            return false;
        }

        $expiresAt = $consent['expires_at'] ?? null;

        return is_int($expiresAt) && $expiresAt >= now()->getTimestamp();
    }

    /**
     * @return array{google_id: string, name: string, email: string, avatar: ?string, expires_at: int}|null
     */
    private function getValidPendingGoogleUser(Request $request): ?array
    {
        $pending = $request->session()->get(self::GOOGLE_PENDING_USER_SESSION_KEY);

        if (! is_array($pending)) {
            return null;
        }

        $expiresAt = $pending['expires_at'] ?? null;
        $googleId = $pending['google_id'] ?? null;
        $name = $pending['name'] ?? null;
        $email = $pending['email'] ?? null;
        $avatar = $pending['avatar'] ?? null;

        if (
            ! is_int($expiresAt)
            || $expiresAt < now()->getTimestamp()
            || ! is_string($googleId)
            || trim($googleId) === ''
            || ! is_string($email)
            || trim($email) === ''
            || ! is_string($name)
            || ($avatar !== null && ! is_string($avatar))
        ) {
            $request->session()->forget(self::GOOGLE_PENDING_USER_SESSION_KEY);

            return null;
        }

        return [
            'google_id' => $googleId,
            'name' => $name !== '' ? $name : $email,
            'email' => $email,
            'avatar' => $avatar,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * The active password rules, so the form can show matching hints.
     *
     * @return array{min: int, mixedCase: bool, numbers: bool, symbols: bool}
     */
    private function passwordRules(): array
    {
        $rules = PasswordRule::default()->appliedRules();

        return [
            'min' => (int) ($rules['min'] ?? 8),
            'mixedCase' => (bool) $rules['mixedCase'],
            'numbers' => (bool) $rules['numbers'],
            'symbols' => (bool) $rules['symbols'],
        ];
    }
}
