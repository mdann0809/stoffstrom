@extends('layouts.app')

@section('titel', 'Papierkorb')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('verwaltung') }}">Verwaltung</a><span>›</span><span>Papierkorb</span></nav>
        <h1>Papierkorb</h1>
        <p class="untertitel">Gelöschte Einträge lassen sich hier wiederherstellen. @can('admin') „Endgültig löschen“ kann man nicht rückgängig machen. @else Endgültig löschen kann nur ein Benutzer mit Vollzugriff. @endcan</p>
    </div>

    @if ($errors->has('papierkorb'))
        <div class="meldung meldung-fehler" role="alert">{{ $errors->first('papierkorb') }}</div>
    @endif

    @php
        $gruppen = [
            ['Chargen', 'charge', $charges, fn ($c) => $c->number.' · '.$c->material, fn ($c) => ($c->constructionSite?->name ?? $c->customer?->name ?? '')],
            ['Baustellen', 'baustelle', $sites, fn ($s) => $s->nameWithNumber(), fn ($s) => $s->customer?->nameWithNumber() ?? ''],
            ['Kunden', 'kunde', $customers, fn ($k) => $k->nameWithNumber(), fn ($k) => $k->city ?? ''],
            ['Sammelhaufwerke', 'sammelhaufwerk', $heaps, fn ($h) => $h->label(), fn ($h) => $h->kind->label()],
            ['Betreiber', 'betreiber', $operators, fn ($o) => $o->name, fn ($o) => $o->addressLine() ?: ''],
        ];
    @endphp

    @foreach ($gruppen as [$label, $type, $items, $title, $sub])
        <section class="karte">
            <h2>{{ $label }} ({{ $items->count() }})</h2>
            @if ($items->isEmpty())
                <p class="klein-grau" style="margin:0">Leer.</p>
            @else
                <ul class="unterpunkte">
                    @foreach ($items as $item)
                        <li>
                            <div>
                                <strong>{{ $title($item) }}</strong>
                                <div class="klein-grau">{{ $sub($item) }} · gelöscht am {{ $item->deleted_at->format('d.m.Y H:i') }}</div>
                            </div>
                            <div class="formular-knoepfe">
                                <form method="POST" action="{{ route('papierkorb.restore', [$type, $item->id]) }}">
                                    @csrf
                                    <button type="submit" class="knopf knopf-klein">Wiederherstellen</button>
                                </form>
                                @can('admin')
                                    <form method="POST" action="{{ route('papierkorb.force', [$type, $item->id]) }}"
                                          data-frage="„{{ $title($item) }}“ endgültig löschen? Das kann nicht rückgängig gemacht werden.{{ $type === 'charge' ? ' Alle Dokumente dieser Charge werden ebenfalls gelöscht.' : '' }}"
                                          onsubmit="return confirm(this.dataset.frage)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="knopf knopf-klein knopf-gefahr">Endgültig löschen</button>
                                    </form>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endsection
