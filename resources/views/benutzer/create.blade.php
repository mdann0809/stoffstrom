@extends('layouts.app')

@section('titel', 'Neuer Benutzer')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <h1>Neuer Benutzer</h1>
        <p class="untertitel"><a href="{{ route('benutzer.index') }}">Benutzer</a> › Neu</p>
    </div>

    <section class="karte">
        <form method="POST" action="{{ route('benutzer.store') }}" class="formular">
            @csrf
            @include('benutzer._formular')
        </form>
    </section>
@endsection
