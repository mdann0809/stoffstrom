@extends('layouts.app')

@section('titel', 'AVV-Schlüssel')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('verwaltung') }}">Verwaltung</a><span>›</span><span>AVV-Schlüssel</span></nav>
        <h1>AVV-Abfallschlüssel</h1>
        <p class="untertitel">Häufig genutzte oben. Gefährliche Abfälle sind mit * gekennzeichnet.</p>
    </div>

    <section class="karte karte-liste">
        <x-suche platzhalter="Schlüssel oder Bezeichnung …" />
        <div class="tabelle-rahmen">
            <table class="tabelle">
                <thead>
                    <tr>
                        <th style="padding-left:20px">Schlüssel</th>
                        <th>Bezeichnung</th>
                        <th>Gefährlich</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($codes as $code)
                        <tr>
                            <td style="padding-left:20px; white-space:nowrap"><strong>{{ $code->displayCode() }}</strong></td>
                            <td>{{ $code->description }}</td>
                            <td>{!! $code->is_hazardous ? '<span class="pill pill-rot">ja</span>' : 'nein' !!}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="leer">
                                Noch keine AVV-Schlüssel eingespielt. Die Liste wird aus der amtlichen Anlage
                                der Abfallverzeichnis-Verordnung übernommen, sobald die Quelle geklärt ist.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $codes->links() }}
    </section>
@endsection
