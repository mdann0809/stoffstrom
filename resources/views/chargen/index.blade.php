@extends('layouts.app')

@use('App\Enums\ChargeStatus')
@use('App\Services\ChargeRules')

@section('titel', 'Chargen')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>{{ ChargeStatus::filters()[$filter][0] === 'Offen' ? 'Offene Chargen' : 'Chargen' }}</h1>
            <p class="untertitel">Alle Entsorgungsvorgänge auf einen Blick</p>
        </div>
        @can('verwalten')
            <a href="{{ route('chargen.create') }}" class="knopf knopf-primaer">+ Neue Charge</a>
        @endcan
    </div>

    <section class="karte karte-liste">
        <form method="GET" class="suchleiste" role="search">
            <input type="hidden" name="filter" value="{{ $filter }}">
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
            <table class="tabelle" style="min-width:1100px">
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
                        @php($customer = $charge->customer())
                        <tr>
                            <td style="padding-left:20px; vertical-align:top; white-space:nowrap"><a href="{{ route('chargen.show', $charge) }}"><strong>{{ $charge->number }}</strong></a></td>
                            <td style="vertical-align:top">
                                <div class="nummer">{{ $customer->displayNumber() ?? '–' }}</div>
                                <div style="font-weight:600">{{ $customer->name }}</div>
                            </td>
                            <td style="vertical-align:top">
                                <div class="nummer">{{ $charge->constructionSite->displayNumber() ?? '–' }}</div>
                                <div>{{ $charge->constructionSite->name }}</div>
                            </td>
                            <td style="vertical-align:top">
                                <div>{{ $charge->material }}</div>
                                <div class="klein-grau">{{ $charge->wasteCode?->displayCode() ?? 'AVV offen' }}</div>
                            </td>
                            <td style="vertical-align:top; white-space:nowrap">{{ $charge->quantityLabel() }}</td>
                            <td style="vertical-align:top">
                                {{ $charge->disposalSite?->name ?? 'offen' }}
                                @if ($charge->disposalSite?->maxClassification)
                                    <span class="klein-grau">({{ $charge->disposalSite->maxClassification->name }})</span>
                                @endif
                            </td>
                            <td style="vertical-align:top"><x-status :status="$charge->status" /></td>
                            <td style="vertical-align:top; white-space:nowrap">
                                {{ $charge->scheduleLabel() }}
                                @if ($charge->follow_up_date && ! $charge->status->isArchived())
                                    <div class="klein-grau">WV {{ $charge->follow_up_date->format('d.m.') }}</div>
                                @endif
                            </td>
                            <td style="vertical-align:top; padding-right:20px">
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
