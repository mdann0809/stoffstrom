{{-- Einfache Fahrer-Aktion mit Standort und kurzer Notiz: "Leer beim Kunden abstellen" / "Leer zurückgeholt" --}}
@extends('layouts.app')

@section('titel', $title.' · Container '.$container->number)
@section('inhalt-klasse', 'inhalt-handy')

@section('inhalt')
    <div class="handy-kopf handy-kopf-mit-zurueck">
        <a href="{{ route('fahrer.container', $container) }}" class="handy-zurueck" aria-label="Abbrechen">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
        </a>
        <div>
            <div class="handy-kopf-info">Container {{ $container->number }}{{ $container->size_m3 ? ' · '.$container->size_m3.' m³' : '' }}</div>
            <h1>{{ $title }}</h1>
        </div>
    </div>

    <x-fehlerliste />

    <form method="POST" action="{{ $action }}" class="formular" style="gap:14px">
        @csrf
        <section class="karte handy-karte">
            <div class="feld">
                <label for="location" class="handy-label">{{ $locationLabel }}</label>
                <input id="location" name="location" type="text" value="{{ old('location') }}" placeholder="{{ $locationPlaceholder }}">
            </div>
            <div class="feld">
                <label for="note" class="handy-label">Notiz (optional)</label>
                <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}" placeholder="{{ $notePlaceholder }}">
            </div>
        </section>
        <button type="submit" class="knopf knopf-primaer knopf-handy knopf-gross">{{ $button }}</button>
    </form>
@endsection
