<?php

namespace App\Models;

use App\Enums\ProgrammingLanguage;
use App\Enums\Theme;
use App\Enums\UserRole;
use App\Services\AuthMailService;
use App\Services\Generation\GenerationService;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Guarded(['id'])]
#[Appends(['avatar_url'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use MustVerifyEmailTrait;
    use Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
            'role' => UserRole::class,
            'theme' => Theme::class,
            'default_language' => ProgrammingLanguage::class,
            'is_banned' => 'boolean',
            'last_streak_date' => 'date',
        ];
    }

    /**
     * get the avatar url attribute
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->avatar ? Storage::disk('s3')->url($this->avatar) : null
        );
    }

    /**
     * Start of "today" in the user's own time zone (SRS F-21), falling back to
     * the app zone until the browser has reported one.
     */
    public function localToday(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone ?? config('app.timezone'))->startOfDay();
    }

    /**
     * Generations this user may still start today. A run that failed because
     * of us (sandbox down, AI error) is given back.
     */
    /**
     * Admin accounts run the admin dashboard; making problems takes a user account.
     */
    public function canGenerate(): bool
    {
        return $this->role !== UserRole::Admin;
    }

    public function generationsLeftToday(): int
    {
        $used = $this->generationJobs()
            ->where('created_at', '>=', $this->localToday()->utc())
            ->where(fn ($query) => $query->whereNull('failure_reason')
                ->orWhereNotIn('failure_reason', [GenerationService::RUNNER_UNAVAILABLE, GenerationService::ERROR, GenerationService::DECLINED]))
            ->count();

        return max(0, (int) config('ai.generation.daily_limit') - $used);
    }

    /** @return HasMany<Problem, $this> */
    public function problems(): HasMany
    {
        return $this->hasMany(Problem::class);
    }

    /** @return HasMany<Attempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /** @return HasMany<GenerationJob, $this> */
    public function generationJobs(): HasMany
    {
        return $this->hasMany(GenerationJob::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function notificationRecipients()
    {
        return $this->hasMany(NotificationRecipient::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        app(AuthMailService::class)->sendVerification($this);
    }

    public function sendPasswordResetNotification($token): void
    {
        app(AuthMailService::class)->sendPasswordReset($this, $token);
    }
}
