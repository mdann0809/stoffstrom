@extends('layouts.app')

@section('titel', $site->name)

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <nav class="pfad" aria-label="Pfad">
                <a href="{{ route('kunden.show', $site->customer) }}">{{ $site->customer->displayNumber() }} {{ $site->customer->name }}</a>
                <span>›</span><span>{{ $site->name }}</span>
            </nav>
            <h1>{{ $site->name }}</h1>
            <p class="untertitel"><span class="nummer">{{ $site->displayNumber() ?? 'ohne Baustellennummer' }}</span></p>
        </div>
        @can('verwalten')
            <a href="{{ route('baustellen.edit', $site) }}" class="knopf">Bearbeiten</a>
        @endcan
    </div>

    <section class="karte">
        <h2>Stammdaten</h2>
        <dl class="daten">
            <div>
                <dt>Kunde</dt>
                <dd>{{ $site->customer->name }} <span class="nummer">{{ $site->customer->displayNumber() }}</span></dd>
            </div>
            <div><dt>Adresse</dt><dd>{{ $site->addressLine() ?: '–' }}</dd></div>
        </dl>
        @if ($site->notes)
            <p style="margin:16px 0 0; white-space:pre-line">{{ $site->notes }}</p>
        @endif
    </section>

    <section class="karte">
        <h2>Chargen dieser Baustelle</h2>
        <p class="klein-grau" style="margin:0">Folgt mit dem nächsten Schritt (Chargen).</p>
    </section>
@endsection
