@extends('layouts.app')

@section('titel', 'Start')

@section('inhalt')
    <div>
        <h1>Hallo {{ auth()->user()->name }}</h1>
        <p class="untertitel">Entsorgungen, Sammelhaufwerke und Container im Kieswerk Rauscheröd</p>
    </div>

    <div class="meldung meldung-ok" role="status">
        <span><strong>Du bist angemeldet</strong> als {{ auth()->user()->role->label() }}. Die Chargen-Übersicht folgt in einem der nächsten Schritte.</span>
    </div>

    <section class="karte">
        <h2>Technischer Stand</h2>
        <dl class="daten">
            <div><dt>Heute</dt><dd>{{ now()->format('d.m.Y') }}, {{ now()->format('H:i') }} Uhr</dd></div>
            <div><dt>Zeitzone</dt><dd>{{ config('app.timezone') }}</dd></div>
            <div><dt>Datenbank</dt><dd>{{ config('database.default') === 'sqlite' ? 'SQLite (lokal)' : config('database.default') }}</dd></div>
            <div><dt>Laravel / PHP</dt><dd>{{ app()->version() }} / {{ PHP_VERSION }}</dd></div>
        </dl>
    </section>
@endsection
