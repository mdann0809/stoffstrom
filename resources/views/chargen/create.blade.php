@extends('layouts.app')

@section('titel', 'Neue Charge')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('start') }}">Chargen</a><span>›</span><span>Neu</span></nav>
        <h1>Neue Charge</h1>
        <p class="untertitel">Die Charge-Nummer wird beim Speichern automatisch vergeben. Status zu Beginn: Anfall (oder Anfrage Entsorger, wenn die Deklaration schon vorliegt).</p>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('chargen.store') }}" class="formular">
            @csrf
            @include('chargen._formular')
        </form>
    </section>
@endsection
