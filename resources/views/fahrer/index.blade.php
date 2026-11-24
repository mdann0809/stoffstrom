@extends('layouts.app')

@use('App\Enums\ContainerStatus')

@section('titel', 'Container')
@section('inhalt-klasse', 'inhalt-handy')

@section('inhalt')
    <div class="handy-kopf">
        <div class="handy-kopf-zeile">
            <h1>Container</h1>
            <span class="handy-kopf-pill">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
        </div>
        <div class="handy-kopf-info">{{ $counts['alle'] }} Container · {{ $counts['belegt'] }} belegt · {{ $counts['frei'] }} frei · {{ $counts['kunde'] }} beim Kunden</div>
    </div>

    <nav class="filter-knoepfe" aria-label="Filter">
        <a href="{{ route('fahrer', array_filter(['suche' => $search])) }}" @class(['aktiv' => $filter === 'alle'])>Alle</a>
        <a href="{{ route('fahrer', array_filter(['filter' => 'belegt', 'suche' => $search])) }}" @class(['aktiv' => $filter === 'belegt'])>Belegt</a>
        <a href="{{ route('fahrer', array_filter(['filter' => 'frei', 'suche' => $search])) }}" @class(['aktiv' => $filter === 'frei'])>Frei</a>
        <a href="{{ route('fahrer', array_filter(['filter' => 'kunde', 'suche' => $search])) }}" @class(['aktiv' => $filter === 'kunde'])>Beim Kunden</a>
    </nav>

    <form method="GET" action="{{ route('fahrer') }}" class="handy-suche" role="search">
        @if ($filter !== 'alle') <input type="hidden" name="filter" value="{{ $filter }}"> @endif
        <label for="suche" class="sr-only">Suchen</label>
        <input id="suche" name="suche" type="search" value="{{ $search }}" placeholder="Nummer, Charge, Baustelle …">
        <button type="submit" class="knopf">Suchen</button>
    </form>

    <div class="container-liste">
        @forelse ($containers as $container)
            @php($charge = $container->currentOccupancy?->charge)
            @php([$bg, $fg] = $container->status->colors())
            <a href="{{ route('fahrer.container', $container) }}" class="container-zeile">
                <div class="container-nummer" style="background: {{ $container->status === ContainerStatus::Occupied ? 'var(--blau)' : $bg }}; color: {{ $container->status === ContainerStatus::Occupied ? '#fff' : $fg }}">
                    {{ $container->number }}
                    @if ($container->size_m3) <span>{{ $container->size_m3 }} m³</span> @endif
                </div>
                <div class="container-text">
                    <div class="container-titel">
                        <strong>
                            @if ($container->status === ContainerStatus::Occupied)
                                {{ $charge?->material ?? 'Charge unbekannt' }}
                            @elseif ($container->status === ContainerStatus::AtCustomer)
                                leer gestellt
                            @else
                                leer
                            @endif
                        </strong>
                        <x-status :status="$container->status" />
                    </div>
                    <div class="klein-grau">
                        @if ($charge)
                            {{ $charge->number }}
                            @if ($charge->isHazardous()) · <strong style="color: var(--fehler-text)">gefährlich</strong> @endif
                            ·
                        @elseif ($container->status === ContainerStatus::Occupied)
                            <strong style="color: #7a4a00">Büro ordnet zu</strong> ·
                        @endif
                        {{ $container->location ?: 'Standort offen' }}
                    </div>
                    @if ($container->status_note)
                        <div class="klein-mittel"><strong>Notiz:</strong> {{ \Illuminate\Support\Str::limit($container->status_note, 60) }}</div>
                    @endif
                    @if ($container->notes)
                        <div class="klein-grau">Büro: {{ \Illuminate\Support\Str::limit($container->notes, 50) }}</div>
                    @endif
                </div>
            </a>
        @empty
            <p class="leer karte">Keine Container gefunden.</p>
        @endforelse
    </div>
@endsection
