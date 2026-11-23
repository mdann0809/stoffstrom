<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wird ein Benutzer deaktiviert, während er angemeldet ist,
 * wird er beim nächsten Seitenaufruf sofort abgemeldet.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Dein Konto ist deaktiviert. Bitte wende dich an das Büro.']);
        }

        return $next($request);
    }
}
