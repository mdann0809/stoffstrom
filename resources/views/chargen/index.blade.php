@extends('layouts.app')

@use('App\Enums\ChargeStatus')
@use('App\Services\ChargeRules')

@section('titel', 'Chargen')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>{{ $title }}</h1>
            <p class="untertitel">Alle Entsorgungsvorgänge auf einen Blick</p>
        </div>
        @can('verwalten')
            <a href="{{ route('chargen.create') }}" class="knopf knopf-primaer">+ Neue Charge</a>
        @endcan
    </div>

    {{-- ---------- Kennzahlen (Klick filtert die Liste) ---------- --}}
    <div class="kennzahlen">
        <a href="{{ route('start') }}" @class(['kennzahl', 'aktiv' => $filter === 'offen'])>
            <span class="kennzahl-titel">Offene Chargen</span>
            <span class="kennzahl-wert">{{ $overview->open }}</span>
        </a>
        <a href="{{ route('start', ['filter' => 'angekuendigt']) }}" @class(['kennzahl', 'aktiv' => $filter === 'angekuendigt'])>
            <span class="kennzahl-titel">Angekündigt bis KW {{ $overview->announcedUntil->isoWeek() }}</span>
            <span class="kennzahl-wert">{{ count($overview->announcedIds) }}</span>
        </a>
        <a href="{{ route('start', ['filter' => 'nachfassen']) }}" @class(['kennzahl', 'kennzahl-gelb' => count($overview->followUpIds) > 0, 'aktiv' => $filter === 'nachfassen'])>
            <span class="kennzahl-titel">Angebote zum Nachfassen</span>
            <span class="kennzahl-wert">{{ count($overview->followUpIds) }}</span>
        </a>
        <a href="{{ route('start', ['filter' => 'handlung']) }}" @class(['kennzahl', 'kennzahl-rot' => count($overview->actionIds) > 0, 'aktiv' => $filter === 'handlung'])>
            <span class="kennzahl-titel">Handlungsbedarf (nachhaken, Unterlagen fehlen)</span>
            <span class="kennzahl-wert">{{ count($overview->actionIds) }}</span>
        </a>
    </div>

    @if ($overview->unassignedContainers > 0)
        <div class="meldung meldung-hinweis" role="status">
            <span style="flex:1 1 300px"><strong>Container ohne Charge:</strong> {{ $overview->unassignedContainers === 1 ? '1 Container ist' : $overview->unassignedContainers.' Container sind' }} belegt, aber keiner Charge zugeordnet.</span>
            <a href="{{ route('container.index') }}" style="font-weight:600">Zuordnen</a>
        </div>
    @endif

    @if (count($overview->followUpIds) > 0 && $filter !== 'nachfassen')
        <div class="meldung meldung-hinweis" role="status">
            <span style="flex:1 1 300px"><strong>Wiedervorlage fällig:</strong> {{ count($overview->followUpIds) === 1 ? '1 Charge wartet' : count($overview->followUpIds).' Chargen warten' }} auf Nachfassen.</span>
            <a href="{{ route('start', ['filter' => 'nachfassen']) }}" style="font-weight:600">Anzeigen</a>
        </div>
    @endif

    <section class="karte karte-liste">
        <form method="GET" class="suchleiste" role="search">
            <input type="hidden" name="filter" value="{{ array_key_exists($filter, ChargeStatus::filters()) ? $filter : 'alle' }}">
            <label for="q" class="sr-only">Suche</label>
            <div class="suchfeld">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#55636f" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Suche nach Kunde, Baustelle, Material, AVV oder #Nummer …">
            </div>
            <button type="submit" class="knopf">Suchen</button>
            <div class="filterleiste" role="group" aria-label="Statusfilter">
                @foreach (ChargeStatus::filters() as $key => [$label])
                    <a href="{{ route('start', array_filter(['filter' => $key, 'q' => request('q')])) }}"
                       @class(['aktiv' => $filter === $key]) @if ($filter === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </form>

        <div class="tabelle-rahmen">
            <table class="tabelle tabelle-chargen">
                <thead>
                    <tr>
                        <th style="padding-left:20px">Charge</th>
                        <th>Kunde</th>
                        <th>Baustelle</th>
                        <th>Material · AVV</th>
                        <th>Menge</th>
                        <th>Ziel</th>
                        <th>Status</th>
                        <th>Termin</th>
                        <th style="padding-right:20px">Hinweise</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($charges as $charge)
                        @php($customer = $charge->customer)
                        <tr>
                            <td class="spalte-nr" data-label="Charge">
                                <a href="{{ route('chargen.show', $charge) }}"><strong>{{ $charge->number }}</strong></a>
                                <span class="nur-handy"><x-status :status="$charge->status" /></span>
                            </td>
                            <td data-label="Kunde">
                                {{-- Klick führt zum Kunden bzw. zur Baustelle (Mike, 27.11.2026) --}}
                                <a href="{{ route('kunden.show', $customer) }}" class="zellen-link">
                                    <span style="font-weight:600">{{ $customer->name }}</span>
                                    <span class="nummer">{{ $customer->displayNumber() ?? '–' }}</span>
                                </a>
                            </td>
                            <td data-label="Baustelle">
                                @if ($charge->constructionSite)
                                    <a href="{{ route('baustellen.show', $charge->constructionSite) }}" class="zellen-link">
                                        <span>{{ $charge->constructionSite->name }}</span>
                                        <span class="nummer">{{ $charge->constructionSite->displayNumber() ?? '–' }}</span>
                                    </a>
                                @else
                                    <span class="klein-grau">ohne Baustelle</span>
                                @endif
                            </td>
                            <td data-label="Material">
                                <div>{{ $charge->material }}</div>
                                <div class="klein-grau">{{ $charge->wasteCode?->displayCode() ?? 'AVV offen' }}</div>
                            </td>
                            <td data-label="Menge" class="ohne-umbruch">{{ $charge->quantityLabel() }}</td>
                            <td data-label="Ziel">
                                {{ $charge->disposalSite?->name ?? 'offen' }}
                                @if ($charge->disposalSite?->maxClassification)
                                    <span class="klein-grau">({{ $charge->disposalSite->maxClassification->name }})</span>
                                @endif
                            </td>
                            <td data-label="Status" class="nur-gross"><x-status :status="$charge->status" /></td>
                            <td data-label="Termin" class="ohne-umbruch">
                                {{ $charge->scheduleLabel() }}
                                @if ($charge->follow_up_date && ! $charge->status->isArchived())
                                    <div class="klein-grau">WV {{ $charge->follow_up_date->format('d.m.') }}</div>
                                @endif
                            </td>
                            <td data-label="Hinweise" class="spalte-hinweise">
                                @foreach (ChargeRules::hints($charge) as $hint)
                                    <span class="hinweis hinweis-{{ $hint['kind'] }}">{{ $hint['text'] }}</span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="leer">Keine Chargen für diese Auswahl.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $charges->links() }}
    </section>
@endsection
