@extends('layouts.app')

@section('titel', 'Steckbrief '.$charge->number)
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('chargen.show', $charge) }}">{{ $charge->number }}</a><span>›</span><span>Steckbrief</span>
        </nav>
        <h1>Steckbrief für den Fahrer</h1>
        <p class="untertitel">Bild im Hochformat zum Verschicken per WhatsApp. Ohne Preise und interne Notizen.</p>
    </div>

    <div class="formular-knoepfe">
        <button type="button" id="steckbrief-teilen" class="knopf knopf-primaer" hidden>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"></path></svg>
            Teilen (z. B. WhatsApp)
        </button>
        <a id="steckbrief-download" class="knopf" hidden>Bild herunterladen (JPG)</a>
        <a href="{{ route('chargen.show', $charge) }}" class="knopf">Zurück zur Charge</a>
    </div>

    <div id="steckbrief-gekuerzt" class="meldung meldung-hinweis" role="status" hidden>
        Die Hinweise für den Fahrer waren zu lang für das Bild und wurden gekürzt (…). Bitte kürzer fassen.
    </div>

    <p id="steckbrief-laedt" class="klein-grau">Bild wird erstellt …</p>
    <img id="steckbrief-bild" class="steckbrief-bild" alt="Steckbrief {{ $charge->number }}" hidden>

    <p class="klein-grau" style="margin:0">
        Am Handy öffnet „Teilen“ direkt die Auswahl mit WhatsApp. Am PC: Bild herunterladen und in WhatsApp Web
        oder WhatsApp Desktop als Anhang verschicken.
    </p>

    <script type="application/json" id="steckbrief-daten">{!! json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    <script src="{{ asset('js/steckbrief.js') }}?v={{ filemtime(public_path('js/steckbrief.js')) }}"></script>
@endsection
