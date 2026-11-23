@extends('layouts.app')

@section('titel', 'Neue Baustelle')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('baustellen.index') }}">Baustellen</a><span>›</span><span>Neu</span></nav>
        <h1>Neue Baustelle</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('baustellen.store') }}" class="formular">
            @csrf
            @include('baustellen._formular')
        </form>
    </section>
@endsection
