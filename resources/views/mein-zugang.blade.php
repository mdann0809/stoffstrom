@extends('layouts.app')

@section('titel', 'Mein Zugang')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <h1>Mein Zugang</h1>
        <p class="untertitel">Deinen Namen und dein Passwort ändern</p>
    </div>

    <section class="karte">
        <dl class="daten" style="margin-bottom:18px">
            <div><dt>Benutzername</dt><dd class="nur-anzeige">{{ $user->username }}</dd></div>
            <div><dt>Rolle</dt><dd class="nur-anzeige">{{ $user->role->label() }}</dd></div>
            <div><dt>Bereiche</dt><dd class="nur-anzeige">{{ $user->areaLabels() }}</dd></div>
        </dl>
        <p class="klein-grau" style="margin:0 0 18px">
            Benutzername, Rolle und Bereiche legt ein Benutzer mit Vollzugriff fest.
            @can('admin') Das machst du unter <a href="{{ route('benutzer.index') }}">Verwaltung → Benutzer</a>. @endcan
        </p>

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

        <form method="POST" action="{{ route('mein-zugang.update') }}" class="formular">
            @csrf
            @method('PUT')

            <div class="feld">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="100"
                       @class(['ungueltig' => $errors->has('name')])>
                <span class="hilfe">So erscheinst du im Verlauf und oben rechts.</span>
            </div>

            <hr class="trenner">
            <h2 style="margin:0">Passwort ändern</h2>
            <p class="klein-grau" style="margin:0">Nur ausfüllen, wenn du ein neues Passwort willst.</p>

            <div class="feld">
                <label for="current_password">Bisheriges Passwort</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                       @class(['ungueltig' => $errors->has('current_password')])>
            </div>
            <div class="feld-reihe">
                <div class="feld">
                    <label for="password">Neues Passwort</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                           @class(['ungueltig' => $errors->has('password')])>
                    <span class="hilfe">Mindestens 8 Zeichen.</span>
                </div>
                <div class="feld">
                    <label for="password_confirmation">Neues Passwort wiederholen</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
                </div>
            </div>

            <div class="formular-knoepfe">
                <button type="submit" class="knopf knopf-primaer">Speichern</button>
            </div>
        </form>
    </section>
@endsection
