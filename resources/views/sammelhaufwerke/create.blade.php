@extends('layouts.app')

@section('titel', 'Neues Sammelhaufwerk')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('sammelhaufwerke.index') }}">Sammelhaufwerke</a><span>›</span><span>Neu</span></nav>
        <h1>Neues Sammelhaufwerk</h1>
        <p class="untertitel">Die Nummer (JJJJ-NN) wird beim Speichern automatisch vergeben. Status zu Beginn: In Befüllung.</p>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('sammelhaufwerke.store') }}" class="formular">
            @csrf
            @include('sammelhaufwerke._formular')
        </form>
    </section>
@endsection
