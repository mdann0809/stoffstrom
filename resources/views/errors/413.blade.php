@extends('layouts.app')

@section('titel', 'Zu groß')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <h1>Datei zu groß</h1>
    <p class="untertitel">Die Dateien waren zusammen zu groß zum Hochladen. Bitte weniger oder kleinere Dateien auf einmal hochladen (höchstens 20 MB pro Datei).</p>
    <p><a class="knopf" href="javascript:history.back()">Zurück</a></p>
@endsection
