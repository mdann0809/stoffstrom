@extends('layouts.app')

@section('titel', 'Kein Zugriff')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <h1>Kein Zugriff</h1>
    <div class="meldung meldung-fehler" role="alert">
        Für diese Seite oder Aktion hast du keine Berechtigung.
    </div>
    <p><a class="knopf" href="{{ url('/') }}">Zur Startseite</a></p>
@endsection
