@extends('layouts.app')

@section('titel', 'Charge bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('start') }}">Chargen</a><span>›</span>
            <a href="{{ route('chargen.show', $charge) }}">{{ $charge->number }}</a><span>›</span><span>Bearbeiten</span>
        </nav>
        <h1>{{ $charge->number }} bearbeiten</h1>
        <p class="untertitel">Den Status änderst du auf der Detailseite.</p>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('chargen.update', $charge) }}" class="formular">
            @csrf
            @method('PUT')
            @include('chargen._formular')
        </form>
    </section>
@endsection
