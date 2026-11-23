@extends('layouts.app')

@section('titel', 'Baustelle bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('baustellen.index') }}">Baustellen</a><span>›</span>
            <a href="{{ route('baustellen.show', $site) }}">{{ $site->name }}</a><span>›</span><span>Bearbeiten</span>
        </nav>
        <h1>Baustelle bearbeiten</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('baustellen.update', $site) }}" class="formular">
            @csrf
            @method('PUT')
            @include('baustellen._formular')
        </form>
    </section>
@endsection
