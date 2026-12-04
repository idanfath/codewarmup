<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * handle incoming request
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // only proceed if user is verified
        if (! $user) {
            return redirect()->route('login')->with('error', 'Masuk dulu untuk melanjutkan.');
        } elseif (! $user->hasVerifiedEmail()) {
            $url = URL::signedRoute('verification.notice', ['user' => $user->id]);

            return redirect()
                ->to($url)
                ->with('error', 'Verifikasi emailmu dulu untuk melanjutkan.');
        }

        return $next($request);
    }
}
