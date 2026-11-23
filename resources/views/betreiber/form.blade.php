@extends('layouts.app')

@section('titel', $operator->exists ? 'Betreiber bearbeiten' : 'Neuer Betreiber')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('betreiber.index') }}">Betreiber</a><span>›</span>
            <span>{{ $operator->exists ? $operator->name : 'Neu' }}</span>
        </nav>
        <h1>{{ $operator->exists ? 'Betreiber bearbeiten' : 'Neuer Betreiber' }}</h1>
    </div>

    <section class="karte">
        <form method="POST" class="formular"
              action="{{ $operator->exists ? route('betreiber.update', $operator) : route('betreiber.store') }}">
            @csrf
            @if ($operator->exists) @method('PUT') @endif
            <x-fehlerliste />

            <x-feld name="name" label="Name" :value="$operator->name" required />
            <x-feld name="street" label="Straße und Hausnummer" :value="$operator->street" />
            <div class="feld-reihe">
                <x-feld name="zip" label="PLZ" :value="$operator->zip" inputmode="numeric" />
                <x-feld name="city" label="Ort" :value="$operator->city" />
            </div>
            <x-feld name="contact_name" label="Ansprechpartner" :value="$operator->contact_name" />
            <div class="feld-reihe">
                <x-feld name="phone" label="Telefon" type="tel" :value="$operator->phone" />
                <x-feld name="email" label="E-Mail" type="email" :value="$operator->email" />
            </div>
            <x-feld name="notes" label="Notizen" type="textarea" :value="$operator->notes" />

            <div class="formular-knoepfe">
                <button type="submit" class="knopf knopf-primaer">{{ $operator->exists ? 'Speichern' : 'Betreiber anlegen' }}</button>
                <a href="{{ route('betreiber.index') }}" class="knopf">Abbrechen</a>
            </div>
        </form>
    </section>
@endsection
