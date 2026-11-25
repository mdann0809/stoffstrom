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
        <a class="kachel" href="{{ route('betreiber.index') }}">
            <strong>Betreiber</strong>
            <span class="klein-grau">Betreiber der Entsorgungsstellen</span>
        </a>
        @can('verwalten')
            <a class="kachel" href="{{ route('papierkorb') }}">
                <strong>Papierkorb</strong>
                <span class="klein-grau">@can('admin') Gelöschtes wiederherstellen oder endgültig löschen @else Gelöschtes wiederherstellen @endcan</span>
            </a>
        @endcan
        @can('admin')
            <a class="kachel" href="{{ route('benutzer.index') }}">
                <strong>Benutzer</strong>
                <span class="klein-grau">Zugänge, Rollen, Bereiche, Passwörter</span>
            </a>
            <a class="kachel" href="{{ route('export') }}">
                <strong>Export &amp; Backup</strong>
                <span class="klein-grau">Archiv-ZIP für OneDrive, Backups herunterladen</span>
            </a>
        @endcan
        <a class="kachel" href="{{ route('mein-zugang') }}">
            <strong>Mein Zugang</strong>
            <span class="klein-grau">Eigenes Passwort und Namen ändern</span>
        </a>
    </div>
@endsection
