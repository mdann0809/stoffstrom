<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Legt einen Benutzer über die Kommandozeile an (vor allem den ersten Admin).
 * Das Passwort wird verdeckt eingegeben und nirgends gespeichert außer als sicherer Hash.
 *
 * Aufruf:  php artisan stoffstrom:benutzer-anlegen
 */
class CreateUserCommand extends Command
{
    protected $signature = 'stoffstrom:benutzer-anlegen';

    protected $description = 'Neuen Benutzer anlegen (z. B. den ersten Admin mit Vollzugriff)';

    public function handle(): int
    {
        $this->info('Neuen Benutzer für Stoffstrom anlegen');
        $this->newLine();

        $name = $this->askValid('Name (z. B. Mike)', ['required', 'string', 'max:100']);

        $username = Str::lower(trim($this->askValid(
            'Benutzername zum Anmelden (nur Kleinbuchstaben, Ziffern, . _ -)',
            ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            transform: fn ($value) => Str::lower(trim((string) $value)),
        )));

        $roleLabel = $this->choice('Rolle', array_values(Role::options()), 0);
        $role = array_search($roleLabel, Role::options(), true);

        // Passwort verdeckt abfragen, zweimal zur Sicherheit
        while (true) {
            $password = (string) $this->secret('Passwort (mind. 8 Zeichen, wird beim Tippen nicht angezeigt)');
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

        User::create([
            'name' => $name,
            'username' => $username,
            'role' => $role,
            'is_active' => true,
            'password' => $password,
        ]);

        $this->newLine();
        $this->info("Fertig: Benutzer „{$username}“ ({$roleLabel}) wurde angelegt.");
        $this->line('Du kannst dich jetzt unter '.config('app.url').' anmelden.');

        return self::SUCCESS;
    }

    /** Fragt so lange nach, bis die Eingabe gültig ist */
    private function askValid(string $question, array $rules, ?callable $transform = null): string
    {
        while (true) {
            $value = (string) $this->ask($question);
            $checked = $transform ? $transform($value) : $value;
            $validator = Validator::make(['wert' => $checked], ['wert' => $rules], [], ['wert' => 'Eingabe']);
            if ($validator->passes()) {
                return $value;
            }
            $this->error($validator->errors()->first('wert'));
        }
    }
}
