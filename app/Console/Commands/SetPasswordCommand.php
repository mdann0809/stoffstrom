<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Neues Passwort für einen Benutzer setzen, z. B. wenn es vergessen wurde.
 * Das Passwort wird verdeckt eingegeben und nur als sicherer Hash gespeichert.
 *
 * Aufruf:  php artisan stoffstrom:passwort            (fragt nach dem Benutzernamen)
 *          php artisan stoffstrom:passwort michael
 */
class SetPasswordCommand extends Command
{
    protected $signature = 'stoffstrom:passwort {benutzername? : Benutzername zum Anmelden}';

    protected $description = 'Neues Passwort für einen Benutzer setzen (z. B. wenn es vergessen wurde)';

    public function handle(): int
    {
        $username = Str::lower(trim((string) ($this->argument('benutzername') ?? '')));
        if ($username === '') {
            $this->line('Vorhandene Benutzer: '.User::orderBy('username')->pluck('username')->join(', '));
            $username = Str::lower(trim((string) $this->ask('Benutzername')));
        }

        $user = User::where('username', $username)->first();
        if (! $user) {
            $this->error("Benutzer „{$username}“ gibt es nicht.");
            $this->line('Vorhandene Benutzer: '.User::orderBy('username')->pluck('username')->join(', '));

            return self::FAILURE;
        }

        // Passwort verdeckt abfragen, zweimal zur Sicherheit
        while (true) {
            $password = (string) $this->secret('Neues Passwort (mind. 8 Zeichen, wird beim Tippen nicht angezeigt)');
            $validator = Validator::make(['password' => $password], ['password' => ['required', Password::min(8)]]);
            if ($validator->fails()) {
                $this->error($validator->errors()->first('password'));

                continue;
            }
            if ($password !== (string) $this->secret('Passwort wiederholen')) {
                $this->error('Die beiden Passwörter stimmen nicht überein. Bitte noch einmal.');

                continue;
            }
            break;
        }

        $user->password = $password;
        $user->save();

        $this->newLine();
        $this->info("Fertig: Neues Passwort für „{$user->username}“ ({$user->name}) ist gesetzt.");
        if (! $user->is_active) {
            $this->warn('Hinweis: Dieses Konto ist deaktiviert – Anmelden geht erst, wenn es wieder aktiv ist.');
        }

        return self::SUCCESS;
    }
}
