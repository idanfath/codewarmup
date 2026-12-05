<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The practice pages (dashboard, problems, attempts, editor) are for user
 * accounts; an admin is sent to the admin area instead.
 */
class RedirectAdminsToAdminArea
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            return to_route('admin.dashboard');
        }

        return $next($request);
    }
}
