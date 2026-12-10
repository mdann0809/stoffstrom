@extends('layouts.app')

{{-- Stammdaten: ein Menüpunkt statt vier (Mike, 10.12.2026) --}}
@section('titel', 'Stammdaten')

@section('inhalt')
    <div>
        <h1>Stammdaten</h1>
        <p class="untertitel">Kunden, Baustellen, Entsorgungsstellen und Sammelhaufwerke</p>
    </div>

    <div class="kacheln">
        <a class="kachel" href="{{ route('kunden.index') }}">
            <strong>Kunden</strong>
            <span class="klein-grau">{{ \App\Models\Customer::count() }} Kunden mit Ansprechpartnern</span>
        </a>
        <a class="kachel" href="{{ route('baustellen.index') }}">
            <strong>Baustellen</strong>
            <span class="klein-grau">{{ \App\Models\ConstructionSite::count() }} Baustellen</span>
        </a>
        <a class="kachel" href="{{ route('entsorgungsstellen.index') }}">
            <strong>Entsorgungsstellen</strong>
            <span class="klein-grau">{{ \App\Models\DisposalSite::count() }} Ziele mit Annahme-Regeln und Betreibern</span>
        </a>
        <a class="kachel" href="{{ route('sammelhaufwerke.index') }}">
            <strong>Sammelhaufwerke</strong>
            <span class="klein-grau">Haufwerke in Grube Linden</span>
        </a>
    </div>
@endsection
