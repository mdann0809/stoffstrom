{{-- PDF einer Charge für den Archiv-Export (dompdf, Schrift DejaVu Sans) --}}
@use('App\Enums\ChargeStatus')
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>{{ $charge->number }}</title>
    <style>
        @page { margin: 18mm 16mm 18mm 16mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1b2733; }
        h1 { font-size: 16pt; color: #00496d; margin: 0 0 2mm; }
        h2 { font-size: 11pt; color: #00496d; margin: 6mm 0 2mm; border-bottom: 1px solid #c5d0d9; padding-bottom: 1mm; }
        .unter { color: #55636f; margin-bottom: 4mm; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 1.3mm 1.5mm; vertical-align: top; text-align: left; }
        .daten td:first-child { width: 42mm; color: #55636f; }
        .liste { table-layout: fixed; }
        .liste th { background: #e3f0f7; color: #00496d; font-size: 8.5pt; }
        .liste td { border-bottom: 1px solid #e4e7ea; word-wrap: break-word; overflow-wrap: anywhere; }
        .daten td { word-wrap: break-word; }
        .klein { font-size: 8pt; color: #55636f; }
        .fuss { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #55636f; }
        .vorbruch { white-space: pre-line; word-wrap: break-word; }
        .eintrag { border-bottom: 1px solid #e4e7ea; padding: 1.8mm 0; }
        .eintrag-kopf { font-size: 8.5pt; font-weight: bold; color: #00496d; margin-bottom: 0.8mm; }
    </style>
</head>
<body>
    <div class="fuss">{{ $firma }} · Stoffstrom · Archiv-Export vom {{ $datum }}</div>
    @include('export._briefkopf', ['top' => 18, 'left' => 16])

    <h1>{{ $charge->number }} · {{ $charge->material }}</h1>
    <div class="unter">Status: <strong>{{ $charge->status->label() }}</strong>@if ($charge->status === ChargeStatus::NotOrdered && $charge->not_ordered_reason) ({{ $charge->not_ordered_reason }})@endif · angelegt am {{ $charge->created_at?->format('d.m.Y') }}</div>

    <h2>Stammdaten</h2>
    <table class="daten">
        <tr><td>Kunde</td><td>{{ $charge->customer()->nameWithNumber() }}</td></tr>
        <tr><td>Baustelle</td><td>{{ $charge->constructionSite->nameWithNumber() }}{{ $charge->constructionSite->addressLine() ? ' · '.$charge->constructionSite->addressLine() : '' }}</td></tr>
        <tr><td>Ansprechpartner</td><td>{{ $charge->contact ? $charge->contact->label().($charge->contact->phone ? ' · '.$charge->contact->phone : '') : '–' }}</td></tr>
        <tr><td>Material</td><td>{{ $charge->material }}</td></tr>
        <tr><td>AVV-Schlüssel</td><td>{{ $charge->wasteCode ? $charge->wasteCode->displayCode().' – '.$charge->wasteCode->description : '–' }}</td></tr>
        <tr><td>Gefährlicher Abfall</td><td>{{ $charge->isHazardous() ? 'ja · Entsorgungsnachweis-Nr. '.($charge->disposal_proof_number ?: 'fehlt') : 'nein' }}</td></tr>
        <tr><td>Einstufung</td><td>{{ $charge->classification?->name ?? '–' }}{{ $charge->greenfield ? ' · Z0 „grüne Wiese“' : '' }}</td></tr>
        <tr><td>Probenahme</td><td>{{ collect([$charge->sampling_by, $charge->sampling_date?->format('d.m.Y')])->filter()->join(' · ') ?: '–' }}</td></tr>
        <tr><td>Menge geplant</td><td>{{ $charge->quantityLabel() }}</td></tr>
        <tr><td>Ziel</td><td>{{ $charge->disposalSite ? $charge->disposalSite->name.($charge->disposalSite->operator ? ' · '.$charge->disposalSite->operator->name : '') : '–' }}</td></tr>
        <tr><td>Ausführung</td><td>{{ $charge->execution_type?->label() ?? '–' }}</td></tr>
        <tr><td>Termin</td><td>{{ $charge->scheduleLabel() }}</td></tr>
        <tr><td>Wiedervorlage</td><td>{{ $charge->follow_up_date?->format('d.m.Y') ?? '–' }}</td></tr>
        @if ($charge->driver_notes)
            <tr><td>Hinweise für Fahrer</td><td class="vorbruch">{{ $charge->driver_notes }}</td></tr>
        @endif
    </table>

    <h2>Lagerorte</h2>
    @if ($charge->locations->isEmpty())
        <div class="klein">keine</div>
    @else
        <div>{{ $charge->locations->map->label()->join(' · ') }}</div>
    @endif

    <h2>Dokumente ({{ $charge->documents->count() }})</h2>
    @if ($charge->documents->isEmpty())
        <div class="klein">keine</div>
    @else
        <table class="liste">
            <colgroup><col><col style="width:48mm"><col style="width:30mm"></colgroup>
            <tr><th>Datei</th><th>Kategorie</th><th>Hochgeladen</th></tr>
            @foreach ($charge->documents->sortBy(fn ($d) => [$d->category->position(), $d->created_at]) as $doc)
                <tr><td>{{ $doc->original_name }}</td><td>{{ $doc->category->label() }}</td><td>{{ $doc->created_at?->format('d.m.Y H:i') }}</td></tr>
            @endforeach
        </table>
        <div class="klein">Die Dateien liegen im Ordner „Dokumente“ neben diesem PDF.</div>
    @endif

    <h2>Verlauf</h2>
    @if ($charge->events->isEmpty())
        <div class="klein">keine Einträge</div>
    @else
        {{-- Als Blöcke statt Tabelle: lange Einträge (E-Mails) können so über mehrere Seiten laufen --}}
        @foreach ($charge->events->sortBy('occurred_at') as $event)
            <div class="eintrag">
                <div class="eintrag-kopf">{{ $event->occurred_at->format('d.m.Y H:i') }} · {{ $event->typeLabel() }}{{ $event->user ? ' · '.$event->user->name : '' }}</div>
                <div class="vorbruch">@if ($event->type === 'status' && isset($event->data['to'])){{ $event->title ? $event->title.': ' : '' }}{{ ChargeStatus::tryFrom($event->data['from'] ?? '')?->label() ?? '–' }} → {{ ChargeStatus::tryFrom($event->data['to'])?->label() }}@if (! empty($event->data['reason'])) (Grund: {{ $event->data['reason'] }})@endif
@else{{ collect([
    in_array($event->type, ['phone', 'whatsapp'], true) ? ($event->data['partner'] ?? null) : null,
    $event->type === 'email' && ! empty($event->data['from']) ? 'Von '.$event->data['from'] : null,
    $event->title,
    $event->type === 'email' && mb_strlen((string) $event->body) > 1500
        ? \Illuminate\Support\Str::limit($event->body, 1500).(! empty($event->data['document_id'])
            ? "\n(gekürzt – die vollständige E-Mail liegt im Ordner „Dokumente“)"
            : "\n(gekürzt)")
        : $event->body,
])->filter()->join("\n") }}@endif</div>
            </div>
        @endforeach
    @endif
</body>
</html>
