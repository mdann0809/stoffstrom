@extends('layouts.app')

@section('titel', 'Neuer Kunde')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('kunden.index') }}">Kunden</a><span>›</span><span>Neu</span></nav>
        <h1>Neuer Kunde</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('kunden.store') }}" class="formular">
            @csrf
            @include('kunden._formular')
        </form>
    </section>
@endsection
