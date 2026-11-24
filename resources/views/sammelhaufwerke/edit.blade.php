@extends('layouts.app')

@section('titel', $heap->label().' bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('sammelhaufwerke.index') }}">Sammelhaufwerke</a><span>›</span>
            <a href="{{ route('sammelhaufwerke.show', $heap) }}">{{ $heap->code() }}</a><span>›</span><span>Bearbeiten</span>
        </nav>
        <h1>{{ $heap->label() }} bearbeiten</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('sammelhaufwerke.update', $heap) }}" class="formular">
            @csrf
            @method('PUT')
            @include('sammelhaufwerke._formular')
        </form>
    </section>
@endsection
