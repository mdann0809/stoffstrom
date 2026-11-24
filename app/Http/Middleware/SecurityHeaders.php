<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sicherheit im Live-Betrieb (Kap. 8): nur HTTPS und schützende Browser-Header.
 * Lokal (http://stoffstrom.test) wird nichts umgeleitet.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $production = app()->isProduction();

        // Nur HTTPS: http-Aufrufe auf https umleiten
        if ($production && ! $request->secure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=()');
        if ($production) {
            // Browser merkt sich ein Jahr lang: nur noch HTTPS
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
