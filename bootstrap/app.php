<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // PayPal calls this server-to-server; it is protected by signature verification instead.
        $middleware->validateCsrfTokens(except: ['paypal/webhook']);

        $middleware->web(append: [
            // A password change (reset, or a Google takeover being undone) logs out every other session.
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            // Suspended or restricted accounts are logged out on their next request.
            \App\Http\Middleware\EnsureAccountIsActive::class,
            // Logged-in users must confirm their email before they can use any page.
            \App\Http\Middleware\RedirectUnverified::class,
        ]);

        // Clickjacking, MIME sniffing, CSP and HSTS headers on every response.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
