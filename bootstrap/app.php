<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureEmailIsNotVerified;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureNotBanned;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectAdminsToAdminArea;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Routing\Middleware\ValidateSignature;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        // Whitespace in source code and program input is meaningful.
        $middleware->trimStrings(except: ['code', 'stdin']);
        // Written by the sidebar in the browser; read on the server so SSR renders it collapsed or open.
        $middleware->encryptCookies(except: ['sidebar_state', 'sidebar_state_focus']);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnsureNotBanned::class,
        ]);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'admin' => EnsureAdmin::class,
            'user.area' => RedirectAdminsToAdminArea::class,
            'unverified' => EnsureEmailIsNotVerified::class,
            'signed' => ValidateSignature::class,
            'verified' => EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
