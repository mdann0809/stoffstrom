<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Area;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Höchstens so viele Fehlversuche pro Benutzername und Rechner ... */
    private const MAX_ATTEMPTS = 5;

    /** ... innerhalb dieser Sekunden, danach Sperre bis zum Ablauf */
    private const DECAY_SECONDS = 60;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $username = Str::lower(trim($data['username']));
        $throttleKey = 'login:'.$username.'|'.$request->ip();

        // Schutz vor zu vielen Login-Versuchen
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'username' => __('auth.throttle', ['seconds' => $seconds]),
            ]);
        }

        // Nur aktive Benutzer dürfen sich anmelden
        $ok = Auth::attempt([
            'username' => $username,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        if (! $ok) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            throw ValidationException::withMessages([
                'username' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        // Bereich freigegeben? (Mike, 25.11.2026)
        $area = Area::current();
        if (! $request->user()->hasArea($area)) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages([
                'username' => "Du hast keinen Zugang zu {$area->label()}. Bitte wende dich an das Büro.",
            ]);
        }

        $request->session()->regenerate();

        // Fahrer landen immer im Fahrer-Bereich
        if ($request->user()->isDriver()) {
            return redirect()->route('fahrer');
        }

        return redirect()->intended(route('start'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Du wurdest abgemeldet.');
    }
}
