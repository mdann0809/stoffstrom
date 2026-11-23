@extends('layouts.app')

@section('titel', 'Sitzung abgelaufen')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <h1>Sitzung abgelaufen</h1>
    <p class="untertitel">Die Seite war zu lange offen. Bitte lade sie neu und versuche es noch einmal.</p>
    <p><a class="knopf" href="{{ url('/') }}">Neu laden</a></p>
@endsection
