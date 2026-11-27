{{-- Gemeinsames Formular für "Neuer Benutzer" und "Benutzer bearbeiten" --}}
@php($neu = ! $user->exists)

@if ($errors->any())
    <div class="meldung meldung-fehler" role="alert">
        <div>
            <strong>Bitte prüfe deine Eingaben:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="feld-reihe">
    <div class="feld">
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
               @class(['ungueltig' => $errors->has('name')])>
        <span class="hilfe">Vor- und Nachname, z. B. „Andreas Weindl“</span>
    </div>
    <div class="feld">
        <label for="username">Benutzername</label>
        <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required
               autocapitalize="none" spellcheck="false" autocomplete="off"
               @class(['ungueltig' => $errors->has('username')])>
        <span class="hilfe">Zum Anmelden. Nur Kleinbuchstaben, Ziffern, Punkt, Binde- und Unterstrich (z. B. „a.weindl“).</span>
    </div>
</div>

<div class="feld">
    <label for="role">Rolle</label>
    <select id="role" name="role" @class(['ungueltig' => $errors->has('role')])>
        @foreach (\App\Enums\Role::options() as $value => $label)
            <option value="{{ $value }}" @selected(old('role', $user->role?->value) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <span class="hilfe">Vollzugriff: alles, auch Benutzer, Datensicherung und endgültig löschen · Mitarbeiter: arbeitet wie Vollzugriff, aber ohne fremde Benutzer, Datensicherung, Archiv-Export und endgültiges Löschen · Nur lesen: ansehen und drucken · Fahrer: nur Container-Bereich</span>
</div>

{{-- Bereiche (Mike, 25.11.2026): welche Teile der App der Benutzer nutzen darf --}}
<fieldset class="feld bereiche">
    <legend>Bereiche</legend>
    @php($chosen = old('areas', collect(\App\Enums\Area::cases())->filter(fn ($a) => $user->hasArea($a))->map->value->all()))
    @foreach (\App\Enums\Area::cases() as $area)
        <label class="haken">
            <input type="checkbox" name="areas[]" value="{{ $area->value }}" @checked(in_array($area->value, $chosen, true))>
            <span><strong>{{ $area->label() }}</strong> <span class="klein-grau">– {{ $area->hint() }}</span></span>
        </label>
    @endforeach
    @error('areas') <span class="fehler">{{ $message }}</span> @enderror
</fieldset>

@unless ($neu)
    <label class="haken">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
        Benutzer ist aktiv (kann sich anmelden)
    </label>
@endunless

<hr class="trenner">

<div class="feld-reihe">
    <div class="feld">
        <label for="password">{{ $neu ? 'Passwort' : 'Neues Passwort' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @required($neu)
               @class(['ungueltig' => $errors->has('password')])>
        <span class="hilfe">
            Mindestens 8 Zeichen.
            @unless ($neu) Nur ausfüllen, wenn du das Passwort zurücksetzen willst. @endunless
        </span>
    </div>
    <div class="feld">
        <label for="password_confirmation">Passwort wiederholen</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required($neu)>
    </div>
</div>

<div class="formular-knoepfe">
    <button type="submit" class="knopf knopf-primaer">{{ $neu ? 'Benutzer anlegen' : 'Speichern' }}</button>
    <a href="{{ route('benutzer.index') }}" class="knopf">Abbrechen</a>
</div>
