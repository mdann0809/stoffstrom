@extends('layouts.app')

@section('titel', 'Ansprechpartner bearbeiten')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('kunden.index') }}">Kunden</a><span>›</span>
            <a href="{{ route('kunden.show', $contact->customer_id) }}">{{ $contact->customer->name }}</a><span>›</span>
            <span>Ansprechpartner</span>
        </nav>
        <h1>Ansprechpartner bearbeiten</h1>
    </div>
    <section class="karte">
        <form method="POST" action="{{ route('ansprechpartner.update', $contact) }}" class="formular">
            @csrf
            @method('PUT')
            <x-fehlerliste />
            <div class="feld-reihe">
                <x-feld name="name" label="Name" :value="$contact->name" required />
                <x-feld name="function" label="Funktion" :value="$contact->function" hilfe="z. B. Bauleiter, Polier" />
            </div>
            <div class="feld-reihe">
                <x-feld name="phone" label="Telefon" type="tel" :value="$contact->phone" />
                <x-feld name="email" label="E-Mail" type="email" :value="$contact->email" />
            </div>
            <div class="formular-knoepfe">
                <button type="submit" class="knopf knopf-primaer">Speichern</button>
                <a href="{{ route('kunden.show', $contact->customer_id) }}" class="knopf">Abbrechen</a>
            </div>
        </form>
    </section>
@endsection
