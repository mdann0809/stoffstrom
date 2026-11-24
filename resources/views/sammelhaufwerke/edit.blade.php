@extends('layouts.app')

@section('titel', 'Sammelhaufwerk '.$heap->number.' bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('sammelhaufwerke.index') }}">Sammelhaufwerke</a><span>›</span>
            <a href="{{ route('sammelhaufwerke.show', $heap) }}">{{ $heap->number }}</a><span>›</span><span>Bearbeiten</span>
        </nav>
        <h1>Sammelhaufwerk {{ $heap->number }} bearbeiten</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('sammelhaufwerke.update', $heap) }}" class="formular">
            @csrf
            @method('PUT')
            @include('sammelhaufwerke._formular')
        </form>
    </section>
@endsection
