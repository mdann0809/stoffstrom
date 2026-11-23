@extends('layouts.app')

@section('titel', 'Benutzer bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <h1>{{ $user->name }}</h1>
        <p class="untertitel"><a href="{{ route('benutzer.index') }}">Benutzer</a> › Bearbeiten</p>
    </div>

    <section class="karte">
        <form method="POST" action="{{ route('benutzer.update', $user) }}" class="formular">
            @csrf
            @method('PUT')
            @include('benutzer._formular')
        </form>
    </section>
@endsection
