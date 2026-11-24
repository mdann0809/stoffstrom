@extends('layouts.app')

@use('App\Enums\ContainerStatus')

@section('titel', 'Container '.$container->number)
@section('inhalt-klasse', 'inhalt-handy')

@section('inhalt')
    <div class="handy-kopf handy-kopf-mit-zurueck">
        <a href="{{ route('fahrer') }}" class="handy-zurueck" aria-label="Zurück zur Übersicht">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"></path></svg>
        </a>
        <div style="flex-grow:1">
            <div class="handy-kopf-info">Abrollcontainer{{ $container->size_m3 ? ' · '.$container->size_m3.' m³' : '' }}</div>
            <h1>Container {{ $container->number }}</h1>
        </div>
        <x-status :status="$container->status" />
    </div>

    <x-fehlerliste />

    {{-- ---------- Aktuelle Belegung ---------- --}}
    <section class="karte handy-karte">
        <div class="handy-label">Aktuelle Belegung</div>
        @if ($container->status === ContainerStatus::Occupied)
            @if ($charge)
                <div class="handy-gross">{{ $charge->material }}{{ $charge->wasteCode ? ' · '.$charge->wasteCode->displayCode() : '' }}</div>
                @if ($charge->isHazardous()) <div><span class="pill pill-rot">gefährlicher Abfall</span></div> @endif
                <div class="klein-mittel">
                    @can('buero')
                        <a href="{{ route('chargen.show', $charge) }}">{{ $charge->number }}</a>
                    @else
                        {{ $charge->number }}
                    @endcan
                    · Ziel: {{ $charge->disposalSite?->name ?? 'noch offen' }}
                </div>
                <div class="klein-mittel">{{ $charge->constructionSite->nameWithNumber() }} · {{ $charge->customer()->nameWithNumber() }}</div>
            @else
                <div class="handy-gross">Charge unbekannt</div>
                <div class="klein-mittel" style="color:#7a4a00">Das Büro ordnet die Charge zu.</div>
            @endif
            <div class="klein-grau">
                belegt seit {{ $container->currentOccupancy->started_at->format('d.m.Y') }}{{ $container->currentOccupancy->startedBy ? ' · '.$container->currentOccupancy->startedBy->name : '' }}
                @if ($otherContainers) · auch in dieser Charge: {{ implode(', ', $otherContainers) }} @endif
            </div>
            @if ($container->currentOccupancy->photos->isNotEmpty())
                <div class="foto-reihe">
                    @foreach ($container->currentOccupancy->photos as $photo)
                        <a href="{{ route('container.foto', $photo) }}" target="_blank" rel="noopener">
                            <img src="{{ route('container.foto', $photo) }}" alt="Foto vom {{ $photo->created_at->format('d.m.') }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @endif
        @elseif ($container->status === ContainerStatus::AtCustomer)
            <div class="handy-gross" style="color:#7a4a00">leer beim Kunden</div>
            <a href="{{ route('fahrer.belegen', $container) }}" class="knopf knopf-primaer knopf-handy">Neue Belegung erfassen</a>
        @else
            <div class="handy-gross" style="color:var(--ok-text)">leer – frei für neue Belegung</div>
            <a href="{{ route('fahrer.belegen', $container) }}" class="knopf knopf-primaer knopf-handy">Neue Belegung erfassen</a>
        @endif
    </section>

    {{-- ---------- Standort und Notiz ---------- --}}
    <form method="POST" action="{{ route('fahrer.daten', $container) }}" class="karte handy-karte formular" data-gps-form>
        @csrf
        <div class="feld">
            <label for="location" class="handy-label">Standort</label>
            <input id="location" name="location" type="text" value="{{ old('location', $container->location) }}" placeholder="z. B. Werk Rauscheröd, Containerplatz">
            <input type="hidden" name="latitude" value="{{ old('latitude', $container->latitude) }}" data-gps-lat>
            <input type="hidden" name="longitude" value="{{ old('longitude', $container->longitude) }}" data-gps-lng>
            <span class="hilfe" data-gps-info>
                @if ($container->mapUrl())
                    GPS gespeichert · <a href="{{ $container->mapUrl() }}" target="_blank" rel="noopener">auf Karte zeigen</a>
                @endif
            </span>
        </div>
        <button type="button" class="knopf" data-gps-button>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
            Aktuellen GPS-Standort übernehmen
        </button>
        <div class="feld">
            <label for="notes" class="handy-label">Notiz zum Container</label>
            <textarea id="notes" name="notes" rows="2">{{ old('notes', $container->notes) }}</textarea>
            @if ($container->notes_updated_at)
                <span class="hilfe">Zuletzt geändert: {{ $container->notes_updated_at->format('d.m.Y') }}{{ $container->notesUpdatedBy ? ' · '.$container->notesUpdatedBy->name : '' }}</span>
            @endif
        </div>
        <button type="submit" class="knopf knopf-handy">Standort und Notiz speichern</button>
    </form>

    {{-- ---------- Foto ---------- --}}
    <form method="POST" action="{{ route('fahrer.fotos', $container) }}" enctype="multipart/form-data" class="karte handy-karte" data-auto-submit>
        @csrf
        <label class="knopf knopf-handy foto-knopf">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"></path><circle cx="12" cy="13" r="3.5"></circle></svg>
            Foto aufnehmen
            <input type="file" name="photos[]" accept="image/*" capture="environment" multiple class="sr-only" data-auto-submit-input>
        </label>
        <noscript><button type="submit" class="knopf">Foto hochladen</button></noscript>
    </form>

    {{-- ---------- Hauptaktion ---------- --}}
    @if ($container->status === ContainerStatus::Occupied)
        <form method="POST" action="{{ route('fahrer.freigeben', $container) }}" class="handy-aktion"
              data-frage="Container {{ $container->number }} ist entleert und wird freigegeben?" onsubmit="return confirm(this.dataset.frage)">
            @csrf
            <button type="submit" class="knopf-freigeben">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"></path></svg>
                Entleert – Container freigeben
            </button>
            <div class="klein-grau" style="text-align:center">Nur nach Entladung bzw. Entsorgung drücken.</div>
        </form>
    @elseif ($container->status === ContainerStatus::Free)
        <form method="POST" action="{{ route('fahrer.beimkunden', $container) }}" class="karte handy-karte formular">
            @csrf
            <div class="feld">
                <label for="ac_location" class="handy-label">Leer beim Kunden abstellen – wo?</label>
                <input id="ac_location" name="location" type="text" placeholder="z. B. Baustelle Kirchfeld">
            </div>
            <button type="submit" class="knopf knopf-handy">Leer beim Kunden abgestellt</button>
        </form>
    @else
        <form method="POST" action="{{ route('fahrer.zurueck', $container) }}" class="karte handy-karte formular">
            @csrf
            <div class="feld">
                <label for="rt_location" class="handy-label">Leer zurückgeholt – wohin?</label>
                <input id="rt_location" name="location" type="text" placeholder="z. B. Werk Rauscheröd, Containerplatz">
            </div>
            <button type="submit" class="knopf knopf-handy">Leer zurückgeholt – frei</button>
        </form>
    @endif

    {{-- ---------- Verlauf ---------- --}}
    <section class="karte handy-karte">
        <div class="handy-label">Verlauf Container {{ $container->number }}</div>
        @forelse ($events as $event)
            <div class="klein-mittel">{{ $event->occurred_at->format('d.m. H:i') }} · {{ $event->text }}{{ $event->user ? ' · '.$event->user->name : '' }}</div>
        @empty
            <div class="klein-grau">Noch keine Einträge.</div>
        @endforelse
    </section>
@endsection
