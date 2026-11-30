{{--
    Abschlussbericht einer Charge (dompdf, Schrift DejaVu Sans) – Grundlage, siehe App\Services\FinalReport.
    Elemente mit id="seite-…" markieren Seiten, hinter denen der Browser Dokumentseiten einfügt
    bzw. Lesezeichen setzt. Links "#…" springen innerhalb des PDFs.
--}}
@use('App\Enums\ChargeStatus')
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Abschlussbericht {{ $charge->number }}</title>
    <style>
        @page { margin: 18mm 16mm 18mm 16mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1b2733; }
        a { color: #0075ae; text-decoration: none; }
        h1 { font-size: 20pt; color: #00496d; margin: 4mm 0 1mm; }
        h2 { font-size: 13pt; color: #00496d; margin: 0 0 3mm; border-bottom: 1.5px solid #0075ae; padding-bottom: 1.5mm; }
        h3 { font-size: 10.5pt; color: #00496d; margin: 6mm 0 2mm; }
        .unter { color: #55636f; font-size: 11pt; margin-bottom: 6mm; }
        .neue-seite { page-break-before: always; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 1.3mm 1.5mm; vertical-align: top; text-align: left; }
        .daten td:first-child { width: 42mm; color: #55636f; }
        .daten td { word-wrap: break-word; }
        .eckdaten { background: #f3f6f9; border-left: 3px solid #0075ae; margin-bottom: 7mm; }
        .eckdaten td { padding: 1.6mm 3mm; }
        .eckdaten td:first-child { width: 36mm; color: #55636f; }
        .liste { table-layout: fixed; }
        .liste th { background: #e3f0f7; color: #00496d; font-size: 8.5pt; }
        .liste td { border-bottom: 0.3mm solid #b9c7d3; word-wrap: break-word; overflow-wrap: anywhere; }
        .inhalt td { padding: 1.6mm 1.5mm; border-bottom: 1px dotted #c5d0d9; }
        .inhalt .nr { width: 9mm; color: #55636f; }
        .inhalt .art { width: 52mm; color: #55636f; font-size: 8.5pt; }
        .inhalt .haupt td { font-weight: bold; border-bottom: 1px solid #c5d0d9; padding-top: 3mm; }
        .klein { font-size: 8pt; color: #55636f; }
        .fuss { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #55636f; }
        .vorbruch { white-space: pre-line; word-wrap: break-word; }
        .eintrag { border-bottom: 0.6mm solid #8fa3b5; padding: 3mm 0; }
        .eintrag-kopf { font-size: 8.5pt; font-weight: bold; color: #00496d; margin-bottom: 1mm; }
        .eintrag-art { display: inline-block; background: #e3f0f7; color: #00496d; padding: 0.3mm 1.5mm; border-radius: 1mm; font-size: 7.5pt; }
        .dokkopf { background: #00496d; color: #fff; padding: 4mm 5mm; margin-bottom: 4mm; }
        .dokkopf .zaehler { font-size: 8.5pt; color: #b9d6e6; }
        .dokkopf .name { font-size: 13pt; font-weight: bold; margin-top: 1mm; word-wrap: break-word; }
        .dokkopf .meta { font-size: 8.5pt; color: #dbe9f1; margin-top: 1.5mm; }
        .zurueck { font-size: 8.5pt; text-align: right; margin-bottom: 3mm; }
        .hinweis { background: #f3f6f9; border: 1px solid #c5d0d9; padding: 3mm 4mm; margin-top: 3mm; }
    </style>
</head>
<body>
    <div class="fuss">{{ $firma }} · Abschlussbericht {{ $charge->number }} · erstellt am {{ $datum }}</div>
    @include('export._briefkopf', ['top' => 18, 'left' => 16])

    {{-- ---------- Deckblatt mit Inhaltsverzeichnis ---------- --}}
    <div id="inhalt">
        <div class="klein" style="text-transform: uppercase; letter-spacing: 1px;">Abschlussbericht</div>
        <h1>{{ $charge->number }} · {{ $charge->material }}</h1>
        <div class="unter">{{ $charge->customer->nameWithNumber() }} · {{ $charge->siteLabel() }}</div>

        <table class="eckdaten">
            <tr><td>Status</td><td><strong>{{ $charge->status->label() }}</strong></td></tr>
            <tr><td>Zeitraum</td><td>angelegt {{ $charge->created_at?->format('d.m.Y') }}@if ($completed = $statusEvents->last(fn ($e) => ($e->data['to'] ?? null) === ChargeStatus::Completed->value)) · abgeschlossen {{ $completed->occurred_at->format('d.m.Y') }}@endif</td></tr>
            <tr><td>AVV / Einstufung</td><td>{{ $charge->wasteCode?->displayCode() ?? '–' }}{{ $charge->isHazardous() ? ' (gefährlich)' : '' }} · {{ $charge->classification?->name ?? '–' }}</td></tr>
            <tr><td>Menge</td><td>{{ $charge->quantityLabel() }}</td></tr>
            <tr><td>Ziel</td><td>{{ $charge->disposalSite ? $charge->disposalSite->name.($charge->disposalSite->operator ? ' · '.$charge->disposalSite->operator->name : '') : '–' }}</td></tr>
        </table>

        <h2>Inhalt</h2>
        <table class="inhalt">
            <tr class="haupt"><td class="nr">1</td><td colspan="2"><a href="#seite-daten">Charge-Daten und Statusverlauf</a></td></tr>
            <tr class="haupt"><td class="nr">2</td><td colspan="2"><a href="#seite-schriftverkehr">Schriftverkehr</a> <span class="klein">({{ $messages->count() }} {{ $messages->count() === 1 ? 'Eintrag' : 'Einträge' }})</span></td></tr>
            <tr class="haupt"><td class="nr">3</td><td colspan="2">@if ($items->isNotEmpty())<a href="#seite-dok-{{ $items->first()['doc']->id }}">Dokumente</a>@else Dokumente @endif <span class="klein">({{ $items->count() }})</span></td></tr>
            @foreach ($items as $item)
                <tr>
                    <td class="nr">3.{{ $item['nr'] }}</td>
                    <td><a href="#seite-dok-{{ $item['doc']->id }}">{{ $item['doc']->original_name }}</a></td>
                    <td class="art">{{ $item['doc']->category->label() }}</td>
                </tr>
            @endforeach
        </table>
        <p class="klein" style="margin-top: 4mm;">Ein Klick auf einen Eintrag springt zum Abschnitt bzw. Dokument. Von jedem Dokument führt „↑ Inhalt“ hierher zurück. Lesezeichen in der Seitenleiste des PDF-Programms helfen zusätzlich.</p>
    </div>

    {{-- ---------- 1. Charge-Daten ---------- --}}
    <div class="neue-seite" id="seite-daten">
        <div class="zurueck"><a href="#inhalt">↑ Inhalt</a></div>
        <h2>1 · Charge-Daten</h2>
        @include('export._stammdaten')

        <h3>Lagerorte</h3>
        @if ($charge->locations->isEmpty())
            <div class="klein">keine</div>
        @else
            <div>{{ $charge->locations->map->label()->join(' · ') }}</div>
        @endif

        <h3>Statusverlauf</h3>
        @if ($statusEvents->isEmpty())
            <div class="klein">keine Statuswechsel</div>
        @else
            <table class="liste">
                <colgroup><col style="width:32mm"><col><col style="width:38mm"></colgroup>
                <tr><th>Datum</th><th>Status</th><th>Wer</th></tr>
                @foreach ($statusEvents as $event)
                    <tr>
                        <td>{{ $event->occurred_at->format('d.m.Y H:i') }}</td>
                        <td>{{ ChargeStatus::tryFrom($event->data['from'] ?? '')?->label() ?? '–' }} → <strong>{{ ChargeStatus::tryFrom($event->data['to'] ?? '')?->label() ?? '–' }}</strong>@if (! empty($event->data['reason'])) <span class="klein">(Grund: {{ $event->data['reason'] }})</span>@endif</td>
                        <td>{{ $event->user?->name ?? '–' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    {{-- ---------- 2. Schriftverkehr ---------- --}}
    <div class="neue-seite" id="seite-schriftverkehr">
        <div class="zurueck"><a href="#inhalt">↑ Inhalt</a></div>
        <h2>2 · Schriftverkehr</h2>
        @forelse ($messages as $event)
            @php($docId = (int) ($event->data['document_id'] ?? 0))
            <div class="eintrag" id="nachricht-{{ $event->id }}">
                <div class="eintrag-kopf">
                    <span class="eintrag-art">{{ $event->typeLabel() }}</span>
                    {{ $event->occurred_at->format('d.m.Y H:i') }}{{ $event->user ? ' · erfasst von '.$event->user->name : '' }}
                </div>
                @if ($event->type === 'email')
                    @if (! empty($event->data['from']))<div class="klein">Von: {{ $event->data['from'] }}</div>@endif
                    @if (! empty($event->data['to']))<div class="klein">An: {{ is_array($event->data['to']) ? implode(', ', $event->data['to']) : $event->data['to'] }}</div>@endif
                @elseif (in_array($event->type, ['phone', 'whatsapp'], true) && ! empty($event->data['partner']))
                    <div class="klein">Mit: {{ $event->data['partner'] }}</div>
                @endif
                @if ($event->title)<div style="font-weight: bold; margin-top: 0.8mm;">{{ $event->title }}</div>@endif
                @if (filled($event->body))<div class="vorbruch" style="margin-top: 0.8mm;">{{ $event->body }}</div>@endif
                @if ($event->type === 'email' && ! empty($event->data['unreadable']))<div class="klein">(E-Mail-Datei konnte nicht gelesen werden)</div>@endif
                @if ($docId && $items->contains(fn ($i) => $i['doc']->id === $docId))
                    <div class="klein" style="margin-top: 0.8mm;">→ <a href="#seite-dok-{{ $docId }}">Originaldatei bei den Dokumenten</a></div>
                @endif
                @foreach ((array) ($event->data['document_ids'] ?? []) as $photoId)
                    @if ($items->contains(fn ($i) => $i['doc']->id === (int) $photoId))
                        <div class="klein">→ <a href="#seite-dok-{{ $photoId }}">Foto zu diesem Eintrag</a></div>
                    @endif
                @endforeach
            </div>
        @empty
            <div class="klein">kein Schriftverkehr erfasst</div>
        @endforelse
    </div>

    {{-- ---------- 3. Dokumente: je eine Kopfseite ---------- --}}
    @foreach ($items as $item)
        @php($doc = $item['doc'])
        <div class="neue-seite" id="seite-dok-{{ $doc->id }}">
            <div class="zurueck"><a href="#inhalt">↑ Inhalt</a></div>
            <div class="dokkopf">
                <div class="zaehler">Dokument 3.{{ $item['nr'] }} von {{ $items->count() }} · {{ $doc->category->label() }}</div>
                <div class="name">{{ $doc->original_name }}</div>
                <div class="meta">hochgeladen am {{ $doc->created_at?->format('d.m.Y H:i') }}{{ $doc->uploader ? ' von '.$doc->uploader->name : '' }}</div>
            </div>

            @if ($item['kind'] === 'pdf')
                    <div class="hinweis">Das Dokument folgt auf den nächsten Seiten.</div>
            @elseif ($item['kind'] === 'image')
                    @if ($item['image'])
                        <div style="text-align: center;"><img src="{{ $item['image']['src'] }}" style="width: {{ $item['image']['w'] }}mm; height: {{ $item['image']['h'] }}mm;" alt=""></div>
                    @else
                        <div class="hinweis">Das Bild konnte nicht gelesen werden.</div>
                    @endif
            @elseif ($item['kind'] === 'mail')
                    <div class="hinweis">
                        E-Mail{!! $item['mail'] ? ' vom '.e($item['mail']->occurred_at->format('d.m.Y H:i')).($item['mail']->title ? ': „'.e($item['mail']->title).'“' : '').' – den Text findest du im <a href="#nachricht-'.$item['mail']->id.'">Schriftverkehr</a>.' : '.' !!}
                        <br>Die Originaldatei ist als <strong>Anhang</strong> in diesem PDF enthalten (Büroklammer-Symbol im PDF-Programm).
                    </div>
            @elseif ($item['kind'] === 'file')
                    <div class="hinweis">Diese Datei (z. B. Word, Excel oder ein Handy-Foto im HEIC-Format) lässt sich nicht als Seite darstellen. Sie ist als <strong>Anhang</strong> in diesem PDF enthalten (Büroklammer-Symbol im PDF-Programm).</div>
            @else
                    <div class="hinweis">Die Datei ist nicht mehr vorhanden.</div>
            @endif
        </div>
    @endforeach
</body>
</html>
