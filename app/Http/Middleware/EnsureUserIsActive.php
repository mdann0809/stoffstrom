<?php

namespace App\Http\Middleware;

use App\Enums\Area;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wird ein Benutzer deaktiviert oder ihm der Bereich (z. B. Stoffstrom) entzogen,
 * während er angemeldet ist, wird er beim nächsten Seitenaufruf sofort abgemeldet.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            return $this->logout($request, 'Dein Konto ist deaktiviert. Bitte wende dich an das Büro.');
        }

        $area = Area::current();
        if ($user && ! $user->hasArea($area)) {
            return $this->logout($request, "Du hast keinen Zugang zu {$area->label()}. Bitte wende dich an das Büro.");
        }

        return $next($request);
    }

    private function logout(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['username' => $message]);
    }
}
