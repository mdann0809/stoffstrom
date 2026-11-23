@extends('layouts.app')

@section('titel', 'Baustellen')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Baustellen</h1>
            <p class="untertitel">Baustellen mit #Baustellennummer aus der Warenwirtschaft</p>
        </div>
        @can('verwalten')
            <a href="{{ route('baustellen.create') }}" class="knopf knopf-primaer">+ Neue Baustelle</a>
        @endcan
    </div>

    <section class="karte karte-liste">
        <x-suche platzhalter="Baustelle, Ort, Kunde oder #Nummer …" />
        <div class="tabelle-rahmen">
            <table class="tabelle">
                <thead>
                    <tr>
                        <th style="padding-left:20px">Baustelle</th>
                        <th>Kunde</th>
                        <th>Adresse</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sites as $site)
                        <tr>
                            <td style="padding-left:20px">
                                <a href="{{ route('baustellen.show', $site) }}"><strong>{{ $site->name }}</strong></a>
                                <div class="nummer">{{ $site->displayNumber() ?? '–' }}</div>
                            </td>
                            <td>
                                <a href="{{ route('kunden.show', $site->customer) }}">{{ $site->customer->name }}</a>
                                <div class="nummer">{{ $site->customer->displayNumber() ?? '' }}</div>
                            </td>
                            <td>{{ $site->addressLine() ?: '–' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="leer">Keine Baustellen gefunden.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $sites->links() }}
    </section>
@endsection
