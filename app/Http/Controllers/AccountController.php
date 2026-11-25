<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Mein Zugang (Mike, 25.11.2026): jeder Benutzer – auch Mitarbeiter, Nur lesen und Fahrer –
 * ändert hier seinen Namen und sein Passwort. Benutzername, Rolle und Bereiche legt
 * nur der Vollzugriff in der Benutzerverwaltung fest.
 */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('mein-zugang', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            // Zum Passwortwechsel das alte Passwort eingeben (Schutz bei offen gelassenem Handy)
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'current_password.required_with' => 'Bitte zum Ändern dein bisheriges Passwort eingeben.',
            'current_password.current_password' => 'Das bisherige Passwort stimmt nicht.',
        ], [
            'name' => 'Name', 'current_password' => 'bisheriges Passwort', 'password' => 'neues Passwort',
        ]);

        $user->name = $data['name'];
        $passwordChanged = filled($data['password'] ?? null);
        if ($passwordChanged) {
            $user->password = $data['password'];
        }
        $user->save();

        // Neues Passwort: Anmeldungen auf anderen Geräten beenden, diese bleibt bestehen
        if ($passwordChanged) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('mein-zugang')->with('status', $passwordChanged
            ? 'Gespeichert. Dein Passwort wurde geändert – auf anderen Geräten musst du dich neu anmelden.'
            : 'Gespeichert.');
    }
}
