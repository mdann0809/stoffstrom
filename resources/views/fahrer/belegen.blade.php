@extends('layouts.app')

@section('titel', 'Neue Belegung · Container '.$container->number)
@section('inhalt-klasse', 'inhalt-handy')

@section('inhalt')
    <div class="handy-kopf handy-kopf-mit-zurueck">
        <a href="{{ route('fahrer.container', $container) }}" class="handy-zurueck" aria-label="Abbrechen">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
        </a>
        <div>
            <div class="handy-kopf-info">Container {{ $container->number }}{{ $container->size_m3 ? ' · '.$container->size_m3.' m³' : '' }}</div>
            <h1>Neue Belegung</h1>
        </div>
    </div>

    <x-fehlerliste />

    <form method="POST" action="{{ route('fahrer.belegen.store', $container) }}" enctype="multipart/form-data" class="formular" style="gap:14px">
        @csrf

        <section class="karte handy-karte">
            <div class="handy-label">1 · Foto vom Inhalt <span style="font-weight:500">(empfohlen)</span></div>
            <label class="knopf knopf-handy foto-knopf">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"></path><circle cx="12" cy="13" r="3.5"></circle></svg>
                Foto aufnehmen
                <input type="file" name="photos[]" accept="image/*" capture="environment" multiple class="sr-only" data-foto-liste="#foto-liste">
            </label>
            <div id="foto-liste" class="klein-grau"></div>
        </section>

        <section class="karte handy-karte">
            <div class="handy-label" id="charge-label">2 · Zu welcher Charge?</div>
            <div class="charge-wahl" role="radiogroup" aria-labelledby="charge-label">
                @foreach ($charges as $charge)
                    <label class="charge-option">
                        <input type="radio" name="charge" value="{{ $charge->id }}" @checked(old('charge') === (string) $charge->id)>
                        <span>
                            <strong>{{ $charge->number }} · {{ $charge->material }}@if ($charge->isHazardous()) <span style="color:var(--fehler-text)">(gefährlich)</span>@endif</strong>
                            <small>{{ $charge->customer()->nameWithNumber() }} · {{ $charge->constructionSite->nameWithNumber() }}</small>
                        </span>
                    </label>
                @endforeach
                <label class="charge-option">
                    <input type="radio" name="charge" value="unbekannt" @checked(old('charge') === 'unbekannt') data-unbekannt>
                    <span>
                        <strong>Charge unbekannt</strong>
                        <small>Büro ordnet später zu</small>
                    </span>
                </label>
            </div>
            @if ($charges->isEmpty())
                <div class="klein-grau">Im Moment ist keine Charge beauftragt. Wähle „Charge unbekannt“.</div>
            @endif
        </section>

        <div class="warnung warnung-gelb" role="status" data-show-when="charge=unbekannt">
            <div><strong>Bitte Foto machen.</strong> Ohne Charge erkennt das Büro das Material vor allem am Foto. Das Büro bekommt einen Hinweis zum Zuordnen.</div>
        </div>

        <section class="karte handy-karte">
            <div class="feld">
                <label for="location" class="handy-label">3 · Standort</label>
                <input id="location" name="location" type="text" value="{{ old('location', $container->location) }}" placeholder="z. B. Baustelle Kirchfeld">
            </div>
            <div class="feld">
                <label for="note" class="handy-label">4 · Notiz (optional)</label>
                <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}" placeholder="z. B. Abholung Freitag, Bauleiter informiert">
            </div>
        </section>

        <button type="submit" class="knopf knopf-primaer knopf-handy knopf-gross">Belegung speichern</button>
    </form>
@endsection
