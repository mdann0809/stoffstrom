@extends('layouts.app')

@section('titel', 'Kunden')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Kunden</h1>
            <p class="untertitel">Kunden mit #Kundennummer aus der Warenwirtschaft</p>
        </div>
        @can('verwalten')
            <a href="{{ route('kunden.create') }}" class="knopf knopf-primaer">+ Neuer Kunde</a>
        @endcan
    </div>

    <section class="karte karte-liste">
        <x-suche platzhalter="Name, Ort oder #Kundennummer …" />
        <div class="tabelle-rahmen">
            <table class="tabelle">
                <thead>
                    <tr>
                        <th style="padding-left:20px">Kunde</th>
                        <th>Ort</th>
                        <th>Telefon</th>
                        <th>Baustellen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td style="padding-left:20px">
                                <a href="{{ route('kunden.show', $customer) }}"><strong>{{ $customer->name }}</strong></a>
                                <div class="nummer">{{ $customer->displayNumber() ?? '–' }}</div>
                            </td>
                            <td>{{ trim($customer->zip.' '.$customer->city) ?: '–' }}</td>
                            <td>{{ $customer->phone ?: '–' }}</td>
                            <td>{{ $customer->construction_sites_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="leer">Keine Kunden gefunden.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $customers->links() }}
    </section>
@endsection
