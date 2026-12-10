{{-- Stammdaten-Tabelle einer Charge für PDFs (Archiv-Export, Abschlussbericht) --}}
<table class="daten">
    <tr><td>Kunde</td><td>{{ $charge->customer->nameWithNumber() }}</td></tr>
    <tr><td>Baustelle</td><td>{{ $charge->siteLabel() }}{{ $charge->pickupAddress() ? ' · '.$charge->pickupAddress() : '' }}</td></tr>
    <tr><td>Kaufm. Ansprechpartner</td><td>{{ $charge->commercialContact?->labelWithPhone() ?? '–' }}</td></tr>
    <tr><td>Kontakt vor Ort</td><td>{{ $charge->contact?->labelWithPhone() ?? '–' }}</td></tr>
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
