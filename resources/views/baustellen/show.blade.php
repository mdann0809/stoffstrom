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
        <div class="formular-knoepfe">
            <a href="{{ route('protokoll', ['baustelle', $site->id]) }}" class="knopf knopf-klein">Protokoll</a>
            @can('verwalten')
                <a href="{{ route('baustellen.edit', $site) }}" class="knopf">Bearbeiten</a>
                <form method="POST" action="{{ route('baustellen.destroy', $site) }}"
                      data-frage="Baustelle {{ $site->name }} in den Papierkorb legen?" onsubmit="return confirm(this.dataset.frage)">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="knopf knopf-gefahr">Löschen</button>
                </form>
            @endcan
        </div>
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
        <div class="karte-kopf">
            <h2>Chargen dieser Baustelle</h2>
            @can('verwalten')
                <a href="{{ route('chargen.create', ['baustelle' => $site->id]) }}" class="knopf knopf-klein">+ Neue Charge</a>
            @endcan
        </div>
        @if ($site->charges->isEmpty())
            <p class="klein-grau" style="margin:0">Noch keine Chargen.</p>
        @else
            <ul class="unterpunkte">
                @foreach ($site->charges as $charge)
                    <li>
                        <span><a href="{{ route('chargen.show', $charge) }}"><strong>{{ $charge->number }}</strong></a> · {{ $charge->material }}</span>
                        <x-status :status="$charge->status" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
