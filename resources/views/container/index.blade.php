@extends('layouts.app')

@use('App\Enums\ContainerStatus')

@section('titel', 'Container')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Container</h1>
            <p class="untertitel">Status, Belegung und Standort. Belegen und Freigeben machen die Fahrer am Handy.</p>
        </div>
        <div class="formular-knoepfe">
            @can('container')
                <a href="{{ route('fahrer') }}" class="knopf">Fahrer-Ansicht</a>
            @endcan
            @can('verwalten')
                <a href="{{ route('container.create') }}" class="knopf knopf-primaer">+ Neuer Container</a>
            @endcan
        </div>
    </div>

    <x-fehlerliste />

    {{-- ---------- Offene Aufgaben: Belegung ohne Charge ---------- --}}
    @if ($unassigned->isNotEmpty())
        <section class="karte" style="border-color:#f1c98a; background:#fffaf2">
            <h2 style="color:#7a4a00">Belegt ohne Charge – bitte zuordnen ({{ $unassigned->count() }})</h2>
            <ul class="unterpunkte">
                @foreach ($unassigned as $container)
                    @php($occupancy = $container->currentOccupancy)
                    <li id="container-{{ $container->id }}" style="align-items:flex-start">
                        <div>
                            <strong>{{ $container->label() }}</strong>
                            <div class="klein-grau">
                                belegt am {{ $occupancy->started_at->format('d.m.Y H:i') }}{{ $occupancy->startedBy ? ' von '.$occupancy->startedBy->name : '' }}
                                · {{ $occupancy->location ?: ($container->location ?: 'Standort offen') }}
                            </div>
                            @if ($occupancy->photos->isNotEmpty())
                                <div class="foto-reihe">
                                    @foreach ($occupancy->photos as $photo)
                                        <a href="{{ route('container.foto', $photo) }}" target="_blank" rel="noopener"><img src="{{ route('container.foto', $photo) }}" alt="Foto Container {{ $container->number }}" loading="lazy"></a>
                                    @endforeach
                                </div>
                            @else
                                <div class="klein-grau">Kein Foto.</div>
                            @endif
                        </div>
                        @can('verwalten')
                            <form method="POST" action="{{ route('container.zuordnen', $container) }}" class="feld-reihe" style="align-items:end; min-width:280px">
                                @csrf
                                <div class="feld">
                                    <label for="charge-{{ $container->id }}">Charge</label>
                                    <select id="charge-{{ $container->id }}" name="charge_id" required data-suche="Charge suchen: Nr., Material, Baustelle …">
                                        <option value="">– bitte wählen –</option>
                                        @foreach ($charges as $charge)
                                            <option value="{{ $charge->id }}">{{ $charge->number }} · {{ $charge->material }} — {{ $charge->constructionSite->nameWithNumber() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div><button type="submit" class="knopf knopf-primaer">Zuordnen</button></div>
                            </form>
                        @endcan
                    </li>
                @endforeach
            </ul>
            <p class="klein-grau" style="margin:10px 0 0">Zur Auswahl stehen Chargen von „Beauftragt“ bis „Läuft“. Du kannst den Container auch an der Charge unter „Lagerorte“ eintragen.</p>
        </section>
    @endif

    <section class="karte karte-liste">
        <table class="tabelle">
            <thead>
                <tr>
                    <th style="padding-left:20px">Nummer</th>
                    <th>Größe</th>
                    <th>Status</th>
                    <th>Belegung</th>
                    <th>Standort</th>
                    <th>Notiz</th>
                    <th><span class="sr-only">Aktion</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($containers as $container)
                    @php($charge = $container->currentOccupancy?->charge)
                    <tr @class(['inaktiv' => ! $container->is_active])>
                        <td style="padding-left:20px"><strong>{{ $container->number }}</strong></td>
                        <td>{{ $container->size_m3 ? $container->size_m3.' m³' : '–' }}</td>
                        <td>
                            @if ($container->is_active)
                                <x-status :status="$container->status" />
                            @else
                                <span class="pill">ausgemustert</span>
                            @endif
                        </td>
                        <td>
                            @if ($charge)
                                <a href="{{ route('chargen.show', $charge) }}">{{ $charge->number }}</a> · {{ $charge->material }}
                                <div class="klein-grau">{{ $charge->constructionSite->nameWithNumber() }}</div>
                            @elseif ($container->currentOccupancy)
                                <strong style="color:#7a4a00">Charge unbekannt</strong>
                            @else
                                –
                            @endif
                            @if ($container->status_note)
                                <div class="klein-grau">Notiz Fahrer: {{ $container->status_note }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $container->location ?: '–' }}
                            @if ($container->mapUrl()) <div><a href="{{ $container->mapUrl() }}" target="_blank" rel="noopener" class="klein-grau">Karte</a></div> @endif
                        </td>
                        <td>{{ $container->notes ?: '–' }}</td>
                        <td style="text-align:right; padding-right:20px; white-space:nowrap">
                            @can('container')
                                <a href="{{ route('fahrer.container', $container) }}" class="knopf knopf-klein">Öffnen</a>
                            @endcan
                            <a href="{{ route('protokoll', ['container', $container->id]) }}" class="knopf knopf-klein">Protokoll</a>
                            @can('verwalten')
                                <a href="{{ route('container.edit', $container) }}" class="knopf knopf-klein">Bearbeiten</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="leer">Noch keine Container angelegt.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
