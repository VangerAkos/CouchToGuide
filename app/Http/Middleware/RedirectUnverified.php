<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A logged-in user who has not confirmed their email address can only see the
 * "verify your email" screen (and log out). Visitors who are not logged in are
 * not affected: the public pages stay public.
 */
class RedirectUnverified
{
    /** Routes an unverified user still needs. */
    private const ALLOWED = [
        'verification.notice',
        'verification.verify',
        'verification.send',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail() && ! $request->routeIs(...self::ALLOWED)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Your email address is not verified.'], 403)
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
