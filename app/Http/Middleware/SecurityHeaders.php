<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers for every page: no framing (clickjacking), no MIME
 * sniffing, a Content Security Policy, and HSTS when served over HTTPS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! headers_sent()) {
            header_remove('X-Powered-By'); // do not advertise the PHP version
        }

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Content-Security-Policy', $this->policy());

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(): string
    {
        // While `npm run dev` is running, scripts, styles and hot reload come from the Vite server.
        $vite = '';
        $viteSocket = '';
        if (Vite::isRunningHot()) {
            $origin = rtrim(trim((string) @file_get_contents(Vite::hotFile())), '/');
            $vite = ' '.$origin;
            $viteSocket = ' '.preg_replace('#^http#', 'ws', $origin);
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'".$vite,
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net".$vite,
            "font-src 'self' data: https://fonts.bunny.net".$vite,
            "img-src 'self' data: blob: https:".$vite,
            "connect-src 'self'".$vite.$viteSocket,
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'none'",
            // Checkout and sign-in forms redirect to PayPal and Google.
            "form-action 'self' https://*.paypal.com https://accounts.google.com",
        ]);
    }
}
