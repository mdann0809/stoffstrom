@extends('layouts.app')

@use('App\Enums\HeapKind')
@use('App\Enums\HeapStatus')

@section('titel', 'Sammelhaufwerke')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Sammelhaufwerke · Grube Linden</h1>
            <p class="untertitel">Material ohne eigene Analytik wird hier gesammelt und im Nachgang beprobt · Mengen in Tonnen</p>
        </div>
        @can('verwalten')
            <a href="{{ route('sammelhaufwerke.create') }}" class="knopf knopf-primaer">+ Neues Haufwerk (Nr. {{ $nextNumber }})</a>
        @endcan
    </div>

    <div class="info-leiste">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 7.5v.01"></path></svg>
        <div><strong>Regel Grube Linden:</strong> Jede Charge braucht eine Analytik. Einzige Ausnahme: Die Charge wird einem Sammelhaufwerk zugeordnet (an der Charge unter „Lagerorte“). Dann gilt die Analytik des Haufwerks, sobald sie vorliegt.</div>
    </div>

    @if ($heaps->isEmpty())
        <section class="karte"><p class="leer" style="margin:0">Noch keine Sammelhaufwerke angelegt.</p></section>
    @else
        <div class="haufwerk-kacheln">
            @foreach ($heaps as $heap)
                <a href="{{ route('sammelhaufwerke.show', $heap) }}" class="karte haufwerk-karte">
                    <div class="haufwerk-kopf">
                        <span class="haufwerk-nummer">{{ $heap->number }}</span>
                        <x-status :status="$heap->status" />
                    </div>
                    <div class="klein-mittel">{{ $heap->kind->label() }}</div>

                    @if ($heap->kind === HeapKind::SingleCharge && $heap->charge)
                        <div style="font-size:14px">
                            {{ $heap->charge->customer()->nameWithNumber() }}<br>
                            {{ $heap->charge->constructionSite->nameWithNumber() }}
                        </div>
                    @endif

                    @if ($heap->kind === HeapKind::SmallDeliveries && $heap->status === HeapStatus::Filling)
                        <div>
                            <div class="haufwerk-menge"><strong>{{ $heap->quantityLabel() }}</strong><span class="klein-grau">Ziel ca. 500–1.000 t</span></div>
                            <div class="fuellstand" role="img" aria-label="Füllstand {{ $heap->fillPercent() }} Prozent"><div style="width: {{ $heap->fillPercent() }}%"></div></div>
                        </div>
                    @else
                        <div style="font-size:13px"><strong>{{ $heap->quantityLabel() }}</strong>
                            @if ($heap->charge) <span class="klein-grau">· Charge {{ $heap->charge->number }}</span> @endif
                        </div>
                    @endif

                    <div class="klein-grau">
                        {{ collect([$heap->area, $heap->started_on ? 'seit '.$heap->started_on->format('d.m.Y') : null, $heap->quantity_as_of ? 'Menge laut WaWi, Stand '.$heap->quantity_as_of->format('d.m.') : null])->filter()->join(' · ') }}
                    </div>

                    @if ($heap->resultClassification)
                        <div @class(['haufwerk-ergebnis', 'warn' => $heap->status === HeapStatus::Rejected])>
                            {{ $heap->status === HeapStatus::Rejected ? '✗' : '✓' }} Analytik: {{ $heap->resultClassification->name }}
                        </div>
                    @elseif ($heap->status === HeapStatus::Sampled)
                        <div class="klein-grau">Probenahme {{ $heap->sampling_date?->format('d.m.Y') ?? '' }} · Ergebnis ausstehend</div>
                    @endif
                </a>
            @endforeach
        </div>
    @endif

    <p class="klein-grau" style="margin:0">
        @if ($showAll)
            Es werden alle Haufwerke angezeigt. <a href="{{ route('sammelhaufwerke.index') }}">Nur offene und kürzlich abgeschlossene zeigen</a>
        @else
            Abgeschlossene Haufwerke werden nach 60 Tagen ausgeblendet. <a href="{{ route('sammelhaufwerke.index', ['alle' => 1]) }}">Alle anzeigen</a>
        @endif
    </p>
@endsection
