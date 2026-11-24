@extends('layouts.app')

@section('titel', 'Export & Backup')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('verwaltung') }}">Verwaltung</a><span>›</span><span>Export &amp; Backup</span></nav>
        <h1>Export &amp; Backup</h1>
        <p class="untertitel">Sicherungen der Daten und Archiv zum Ablegen in OneDrive</p>
    </div>

    {{-- ---------- Ebene 2: Archiv-Export ---------- --}}
    <section class="karte">
        <h2>Archiv-Export (ZIP)</h2>
        <p style="margin:0 0 12px">Enthält ein <strong>PDF pro Charge</strong> (Stammdaten und Verlauf), <strong>alle Dokumente</strong> in einem Ordner pro Charge und eine <strong>Excel-Gesamtliste</strong>. Das ZIP kannst du in OneDrive ablegen.</p>
        <form method="POST" action="{{ route('export.archiv') }}" class="feld-reihe" style="align-items:end">
            @csrf
            <div class="feld">
                <label for="jahr">Umfang</label>
                <select id="jahr" name="jahr">
                    <option value="">Alle Chargen ({{ $chargeCount }})</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}">Chargen aus {{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div><button type="submit" class="knopf knopf-primaer">Archiv herunterladen</button></div>
        </form>
        <p class="klein-grau" style="margin:10px 0 0">Bei vielen Dokumenten kann das eine Minute dauern. Chargen im Papierkorb sind nicht enthalten.</p>
    </section>

    {{-- ---------- Ebene 1: Backups ---------- --}}
    <section class="karte">
        <div class="karte-kopf">
            <h2>Backups</h2>
            <form method="POST" action="{{ route('export.backup') }}">
                @csrf
                <button type="submit" class="knopf">Backup jetzt erstellen</button>
            </form>
        </div>
        <p style="margin:0 0 12px">Vollständige Sicherung (Datenbank und alle Dateien). Auf dem Server entsteht jede Nacht automatisch eines, aufbewahrt werden die letzten {{ $keepDays }} Tage. Zum Wiederherstellen siehe README.</p>
        @if ($backups->isEmpty())
            <p class="klein-grau" style="margin:0">Noch kein Backup vorhanden.</p>
        @else
            <ul class="unterpunkte">
                @foreach ($backups->take(40) as $backup)
                    <li>
                        <div>
                            <strong>{{ date('d.m.Y H:i', $backup['time']) }}</strong>
                            <div class="klein-grau">{{ $backup['name'] }} · {{ number_format($backup['size'] / 1048576, 1, ',', '.') }} MB</div>
                        </div>
                        <a href="{{ route('export.download', $backup['name']) }}" class="knopf knopf-klein">Herunterladen</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
