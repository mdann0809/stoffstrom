@extends('layouts.app')

@section('titel', 'Änderungsprotokoll')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ $back }}">Zurück zu {{ $title }}</a></nav>
        <h1>Änderungsprotokoll</h1>
        <p class="untertitel">{{ $title }} · wer hat wann was geändert</p>
    </div>

    <section class="karte">
        <ol class="verlauf">
            @forelse ($logs as $log)
                <li>
                    <div class="kopfzeile">
                        <span class="art">{{ ucfirst($log->eventLabel()) }}</span>
                        <span>{{ $log->created_at->format('d.m.Y · H:i') }} · {{ $log->user?->name ?? 'System' }}</span>
                    </div>
                    @if ($log->changes)
                        <table class="tabelle" style="margin-top:6px">
                            <tbody>
                                @foreach ($log->changes as [$label, $old, $new])
                                    <tr>
                                        <td style="width:30%; padding:6px 8px 6px 0; color:var(--text-leise)">{{ $label }}</td>
                                        <td style="padding:6px 8px"><del style="color:var(--text-leise)">{{ $old }}</del> → <strong>{{ $new }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </li>
            @empty
                <li class="klein-grau">Noch keine Einträge. (Protokolliert wird ab Schritt 6, ältere Änderungen sind nicht erfasst.)</li>
            @endforelse
        </ol>
    </section>
@endsection
