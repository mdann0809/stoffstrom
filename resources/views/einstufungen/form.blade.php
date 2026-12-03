@extends('layouts.app')

@section('titel', $classification->exists ? 'Einstufung bearbeiten' : 'Neue Einstufung')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('einstufungen.index') }}">Einstufungen</a><span>›</span><span>{{ $classification->exists ? $classification->name : 'Neu' }}</span></nav>
        <h1>{{ $classification->exists ? 'Einstufung bearbeiten' : 'Neue Einstufung' }}</h1>
    </div>

    <section class="karte">
        <form method="POST" class="formular"
              action="{{ $classification->exists ? route('einstufungen.update', $classification) : route('einstufungen.store') }}">
            @csrf
            @if ($classification->exists) @method('PUT') @endif
            <x-fehlerliste />

            <div class="feld-reihe">
                <x-feld name="name" label="Bezeichnung" :value="$classification->name" required hilfe="z. B. Z1.1 oder DK I" />
                <x-feld name="rank" label="Rang" type="number" :value="$classification->rank" required
                        hilfe="Kleinere Zahl = besseres Material. In Zehnerschritten (10, 20, 30 …), dann kann man später etwas dazwischen setzen." />
            </div>
            <div class="feld">
                <label for="scale">Leiter</label>
                <select id="scale" name="scale">
                    @foreach (\App\Models\Classification::SCALES as $value => $label)
                        <option value="{{ $value }}" @selected(old('scale', $classification->scale) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="hilfe">Verglichen wird nur innerhalb einer Leiter.</span>
            </div>
            <x-haken name="is_active" label="Aktiv (in Auswahllisten sichtbar)" :checked="$classification->is_active" />

            <div class="formular-knoepfe">
                <button type="submit" class="knopf knopf-primaer">Speichern</button>
                <a href="{{ route('einstufungen.index') }}" class="knopf">Abbrechen</a>
            </div>
        </form>
    </section>
@endsection
