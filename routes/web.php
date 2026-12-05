<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AttemptController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CodeRunController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewChatController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TranscriptionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'home')->name('home');
Route::inertia('/privacy-policy', 'legal/privacyPolicy')->name('legal.privacy');
Route::inertia('/terms-of-service', 'legal/termsOfService')->name('legal.terms');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1,login.submit')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1,register.submit')->name('register.submit');
    Route::get('/password/forgot', [AuthController::class, 'showForgotForm'])->name('password.forgot');
    Route::post('/password/forgot', [AuthController::class, 'submitForgot'])->name('password.forgot.submit')->middleware('throttle:2,1,password.forgot.submit');
    Route::get('/password/reset/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [AuthController::class, 'submitReset'])->name('password.reset.submit')->middleware('throttle:3,1,password.reset.submit');
    Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
    Route::post('/auth/google/register', [AuthController::class, 'redirectToGoogleFromRegister'])->middleware('throttle:10,1,auth.google.register')->name('auth.google.register');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::get('/auth/google/consent', [AuthController::class, 'showGoogleConsent'])->name('auth.google.consent');
    Route::post('/auth/google/consent', [AuthController::class, 'completeGoogleConsent'])->middleware('throttle:10,1,auth.google.consent.submit')->name('auth.google.consent.submit');
    Route::post('/auth/google/consent/cancel', [AuthController::class, 'cancelGoogleConsent'])->name('auth.google.consent.cancel');
});

Route::get('/email/verify/{user}', [AuthController::class, 'verify'])->middleware(['signed', 'throttle:2,1,verification.verify'])->name('verification.verify');

Route::middleware(['auth'])->group(function () {
    Route::get('/email/verify/notice/{user}', [AuthController::class, 'showVerificationNotice'])->name('verification.notice')->middleware(['signed', 'unverified']);
    Route::post('/email/verify/resend', [AuthController::class, 'resendVerification'])->name('verification.send')->middleware(['throttle:1,1,verification.send', 'unverified']);
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'auth.session', 'verified'])
    ->prefix('app')
    ->name('app.')
    ->group(function () {
        // Practice pages: user accounts only; admins are sent to the admin area.
        Route::middleware('user.area')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/soal', [ProblemController::class, 'index'])->name('problems.index');
            Route::delete('/soal/{problem}', [ProblemController::class, 'destroy'])->name('problems.destroy');
            Route::post('/soal/{problem}/attempts', [AttemptController::class, 'store'])->name('attempts.store');

            Route::post('/generate', [GenerationController::class, 'store'])
                ->middleware('throttle:5,1,generations.store')
                ->name('generations.store');
            Route::get('/generate/{generation}', [GenerationController::class, 'show'])->name('generations.show');
            Route::post('/generate/{generation}/answers', [GenerationController::class, 'answer'])->name('generations.answer');
            Route::post('/generate/{generation}/cancel', [GenerationController::class, 'cancel'])->name('generations.cancel');
            Route::post('/generate/{generation}/retry', [GenerationController::class, 'retry'])
                ->middleware('throttle:5,1,generations.retry')
                ->name('generations.retry');

            Route::get('/attempt/{attempt}', [AttemptController::class, 'show'])->name('attempts.show');
            Route::put('/attempt/{attempt}/draft', [AttemptController::class, 'draft'])
                ->middleware('throttle:120,1,attempts.draft')
                ->name('attempts.draft');
            Route::post('/attempt/{attempt}/run', [AttemptController::class, 'run'])
                ->middleware('throttle:30,1,attempts.run')
                ->name('attempts.run');
            Route::post('/attempt/{attempt}/submit', [AttemptController::class, 'submit'])
                ->middleware('throttle:20,1,attempts.submit')
                ->name('attempts.submit');
            Route::post('/attempt/{attempt}/hints', [AttemptController::class, 'openHint'])->name('attempts.hints.store');
            Route::post('/attempt/{attempt}/give-up', [AttemptController::class, 'giveUp'])->name('attempts.give-up');
            Route::post('/attempt/{attempt}/review', [ReviewChatController::class, 'store'])
                ->middleware('throttle:10,1,attempts.review.store')
                ->name('attempts.review.store');
            Route::post('/attempt/{attempt}/review/retry', [ReviewChatController::class, 'retry'])
                ->middleware('throttle:10,1,attempts.review.retry')
                ->name('attempts.review.retry');
            Route::get('/attempt/{attempt}/materials/{file}', [ReviewChatController::class, 'material'])
                ->whereNumber('file')
                ->name('attempts.materials.show');

            Route::get('/editor', [CodeRunController::class, 'editor'])->name('editor');
            Route::post('/run', [CodeRunController::class, 'store'])
                ->middleware('throttle:30,1,run')
                ->name('run');

            Route::post('/transcriptions', [TranscriptionController::class, 'store'])
                ->middleware('throttle:10,1,transcriptions.store')
                ->name('transcriptions.store');
        });

        Route::patch('/preferences', [PreferencesController::class, 'update'])->name('preferences.update');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::delete('/settings/account', [SettingsController::class, 'destroy'])->name('settings.destroy');

        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

        Route::put('/account/password', [AccountController::class, 'updatePassword'])
            ->middleware('throttle:6,1,account.password')
            ->name('account.password');

        if (app()->isLocal()) {
            Route::inertia('/ui', 'app/ui')->name('ui');
        }
    });

// The admin area: admin accounts only, a 404 for anyone else.
Route::middleware(['auth', 'auth.session', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/usage', [Admin\UsageController::class, 'index'])->name('usage');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/ban', [Admin\UserController::class, 'ban'])->name('users.ban');
        Route::put('/users/{user}/tester', [Admin\UserController::class, 'tester'])->name('users.tester');
        Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications', [Admin\NotificationController::class, 'store'])
            ->middleware('throttle:10,1,admin.notifications.store')
            ->name('notifications.store');

        Route::get('/system', [Admin\SystemController::class, 'index'])->name('system');
        Route::post('/system/failed-jobs/{uuid}/retry', [Admin\SystemController::class, 'retry'])->name('system.failed-jobs.retry');
        Route::delete('/system/failed-jobs/{uuid}', [Admin\SystemController::class, 'forget'])->name('system.failed-jobs.forget');

        Route::get('/moderation', [Admin\ModerationController::class, 'index'])->name('moderation.index');
        Route::put('/moderation/{case}/review', [Admin\ModerationController::class, 'review'])->name('moderation.review');
        Route::post('/moderation/{case}/reopen', [Admin\ModerationController::class, 'reopen'])->name('moderation.reopen');
    });

// Unknown URLs still go through the web middleware (session, auth), so the
// 404 page knows who is signed in and uses their saved theme. Error pages are
// sent with Cache-Control: no-store (see AppServiceProvider).
Route::fallback(fn () => abort(404));
