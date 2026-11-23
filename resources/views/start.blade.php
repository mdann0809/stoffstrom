@extends('layouts.app')

@section('titel', 'Start')

@section('inhalt')
    <div>
        <h1>Willkommen bei Stoffstrom</h1>
        <p class="untertitel">Entsorgungen, Sammelhaufwerke und Container im Kieswerk Rauscheröd</p>
    </div>

    <div class="hinweis-ok" role="status">
        <strong>Die App läuft.</strong>
        <span>Als Nächstes kommen Anmeldung und Benutzerrollen.</span>
    </div>

    <section class="karte">
        <h2>Technischer Stand</h2>
        <dl class="daten">
            <div><dt>Heute</dt><dd>{{ now()->format('d.m.Y') }}, {{ now()->format('H:i') }} Uhr</dd></div>
            <div><dt>Zeitzone</dt><dd>{{ config('app.timezone') }}</dd></div>
            <div><dt>Sprache</dt><dd>{{ app()->getLocale() === 'de' ? 'Deutsch' : app()->getLocale() }}</dd></div>
            <div><dt>Datenbank</dt><dd>{{ config('database.default') === 'sqlite' ? 'SQLite (lokal)' : config('database.default') }}</dd></div>
            <div><dt>Laravel</dt><dd>{{ app()->version() }}</dd></div>
            <div><dt>PHP</dt><dd>{{ PHP_VERSION }}</dd></div>
        </dl>
    </section>
@endsection
