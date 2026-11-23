@extends('layouts.app')

@section('titel', 'Verwaltung')

@section('inhalt')
    <div>
        <h1>Verwaltung</h1>
        <p class="untertitel">Listen und Einstellungen</p>
    </div>

    <div class="kacheln">
        <a class="kachel" href="{{ route('einstufungen.index') }}">
            <strong>Einstufungen</strong>
            <span class="klein-grau">Z0 bis DK III mit Rangfolge</span>
        </a>
        <a class="kachel" href="{{ route('avv.index') }}">
            <strong>AVV-Schlüssel</strong>
            <span class="klein-grau">Abfallschlüssel nach Abfallverzeichnis-Verordnung</span>
        </a>
        <a class="kachel" href="{{ route('container.index') }}">
            <strong>Container</strong>
            <span class="klein-grau">Abrollcontainer mit Nummer und Größe</span>
        </a>
        <a class="kachel" href="{{ route('betreiber.index') }}">
            <strong>Betreiber</strong>
            <span class="klein-grau">Betreiber der Entsorgungsstellen</span>
        </a>
        @can('verwalten')
            <a class="kachel" href="{{ route('papierkorb') }}">
                <strong>Papierkorb</strong>
                <span class="klein-grau">Gelöschte Chargen, Baustellen und Kunden wiederherstellen</span>
            </a>
            <a class="kachel" href="{{ route('benutzer.index') }}">
                <strong>Benutzer</strong>
                <span class="klein-grau">Zugänge, Rollen, Passwörter</span>
            </a>
        @endcan
    </div>
@endsection
