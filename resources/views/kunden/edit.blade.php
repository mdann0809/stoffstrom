@extends('layouts.app')

@section('titel', 'Kunde bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('kunden.index') }}">Kunden</a><span>›</span>
            <a href="{{ route('kunden.show', $customer) }}">{{ $customer->name }}</a><span>›</span><span>Bearbeiten</span>
        </nav>
        <h1>Kunde bearbeiten</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('kunden.update', $customer) }}" class="formular">
            @csrf
            @method('PUT')
            @include('kunden._formular')
        </form>
    </section>
@endsection
