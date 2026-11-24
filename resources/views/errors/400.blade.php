@extends('layouts.app')

@section('titel', 'Nicht möglich')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <h1>Das geht gerade nicht</h1>
    <p class="untertitel">{{ $exception->getMessage() ?: 'Diese Aktion passt nicht zum aktuellen Stand – vielleicht hat jemand anderes inzwischen etwas geändert.' }}</p>
    <p>
        <a class="knopf" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Zurück</a>
        <a class="knopf" href="{{ url('/') }}">Zur Startseite</a>
    </p>
@endsection
