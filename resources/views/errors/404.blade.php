@extends('layouts.app')

@section('titel', 'Nicht gefunden')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <h1>Seite nicht gefunden</h1>
    <p class="untertitel">Diese Adresse gibt es nicht (mehr). Vielleicht ein Tippfehler?</p>
    <p><a class="knopf" href="{{ url('/') }}">Zur Startseite</a></p>
@endsection
