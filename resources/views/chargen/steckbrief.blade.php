@php
    $site = $charge->constructionSite;
    $customer = $site->customer;
    $target = $charge->disposalSite;
    $contact = $charge->contact;
@endphp
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Steckbrief {{ $charge->number }}</title>
    <style>
        /* Steckbrief A4 – Gestaltung wie docs/entwurf/3_Steckbrief_A4.html */
        @page { size: A4; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eef2; font-family: Inter, "Segoe UI", system-ui, sans-serif; color: #1b2733; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .werkzeug { max-width: 210mm; margin: 16px auto; display: flex; gap: 8px; justify-content: flex-end; }
        .werkzeug button, .werkzeug a { min-height: 44px; padding: 0 18px; border-radius: 8px; border: 1px solid #0075ae; background: #0075ae; color: #fff; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
        .werkzeug a { background: #fff; color: #1b2733; border-color: #c5d0d9; }
        .blatt { width: 210mm; min-height: 297mm; margin: 0 auto 24px; background: #fff; padding: 14mm 16mm; display: flex; flex-direction: column; gap: 20px; box-shadow: 0 4px 20px rgba(0,0,0,.12); }
        .kopf { display: flex; justify-content: space-between; align-items: center; gap: 24px; padding-bottom: 16px; border-bottom: 3px solid #0075ae; }
        .kopf img { height: 56px; width: auto; }
        .kopf .rechts { text-align: right; }
        .klein-titel { font-size: 12px; color: #55636f; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; }
        .nummer-gross { font-size: 24px; font-weight: 700; color: #00496d; margin-top: 2px; }
        .material { background: #e3f0f7; border-radius: 10px; padding: 16px 20px; }
        .material .klein-titel { color: #00496d; }
        .material .name { font-size: 26px; font-weight: 700; margin-top: 4px; }
        .fakten { display: flex; flex-wrap: wrap; gap: 8px 28px; margin-top: 10px; font-size: 15px; }
        .fakten span { color: #3d4b58; }
        .gefaehrlich { color: #8a1c1c; }
        .zwei { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .kasten { border: 1px solid #c5d0d9; border-radius: 10px; padding: 14px 18px; }
        .kasten .titel { font-size: 17px; font-weight: 700; margin-top: 6px; }
        .kasten .zeile { font-size: 15px; margin-top: 2px; }
        .kasten .grau { font-size: 14px; color: #3d4b58; margin-top: 10px; }
        .raute { color: #005f8e; }
        .telefon { font-size: 18px; font-weight: 700; color: #00496d; margin-top: 2px; }
        .hinweise { border: 2px solid #f1c98a; background: #fff7ec; border-radius: 10px; padding: 14px 18px; }
        .hinweise .klein-titel { color: #7a4a00; }
        .hinweise p { margin: 6px 0 0; font-size: 15px; line-height: 1.5; white-space: pre-line; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #f3f6f9; text-align: left; padding: 8px 10px; border: 1px solid #c5d0d9; }
        td { height: 30px; border: 1px solid #c5d0d9; }
        .fuss { margin-top: auto; padding-top: 12px; border-top: 1px solid #dde4ea; display: flex; justify-content: space-between; gap: 12px; font-size: 11px; color: #55636f; }
        .fehlt { color: #8a1c1c; font-style: italic; }
        @media print {
            body { background: #fff; }
            .werkzeug { display: none; }
            .blatt { width: auto; min-height: 270mm; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="werkzeug">
        <a href="{{ route('chargen.show', $charge) }}">Zurück</a>
        <button type="button" onclick="window.print()">Drucken / als PDF speichern</button>
    </div>

    <main class="blatt">
        <div class="kopf">
            <img src="{{ asset('images/logo-kieswerk.png') }}" alt="Sand- und Kieswerk Rauscheröd">
            <div class="rechts">
                <div class="klein-titel">Material-Steckbrief</div>
                <div class="nummer-gross">{{ $charge->number }}</div>
            </div>
        </div>

        <section class="material">
            <div class="klein-titel">Material</div>
            <div class="name">{{ $charge->material }}</div>
            <div class="fakten">
                <div><span>AVV</span> <strong>{{ $charge->wasteCode?->displayCode() ?? '–' }}</strong></div>
                <div><span>Einstufung</span> <strong>{{ $charge->classification?->name ?? '–' }}</strong></div>
                <div @class(['gefaehrlich' => $charge->isHazardous()])><span>Gefährlich</span> <strong>{{ $charge->isHazardous() ? 'JA' : 'Nein' }}</strong></div>
                <div><span>Menge</span> <strong>{{ $charge->quantityLabel() }}</strong></div>
                @if ($charge->isHazardous() && $charge->disposal_proof_number)
                    <div><span>Nachweis-Nr.</span> <strong>{{ $charge->disposal_proof_number }}</strong></div>
                @endif
            </div>
        </section>

        <div class="zwei">
            <section class="kasten">
                <div class="klein-titel">Abholung – Baustelle</div>
                <div class="titel"><span class="raute">{{ $site->displayNumber() }}</span> {{ $site->name }}</div>
                <div class="zeile">{!! $site->addressLine() ? e($site->addressLine()) : '<span class="fehlt">Adresse fehlt</span>' !!}</div>
                <div class="grau">Kunde: <strong class="raute">{{ $customer->displayNumber() }}</strong> {{ $customer->name }}</div>
                @if ($contact)
                    <div class="zeile" style="margin-top:10px"><strong>Vor Ort:</strong> {{ $contact->label() }}</div>
                    @if ($contact->phone) <div class="telefon">{{ $contact->phone }}</div> @endif
                @endif
            </section>

            <section class="kasten">
                <div class="klein-titel">Ziel – Entsorgungsstelle</div>
                @if ($target)
                    <div class="titel">{{ $target->name }}{{ $target->type ? ' · '.$target->type : '' }}</div>
                    <div class="zeile">{!! $target->addressLine() ? e($target->addressLine()) : '<span class="fehlt">Adresse fehlt</span>' !!}</div>
                    @if ($target->operator) <div class="grau">Betreiber: {{ $target->operator->name }}</div> @endif
                    @if ($target->maxClassification)
                        <div class="zeile" style="margin-top:10px"><strong>Annahme bis:</strong> {{ $target->maxClassification->name }}</div>
                    @endif
                @else
                    <div class="titel fehlt">Noch kein Ziel festgelegt</div>
                @endif
            </section>
        </div>

        @if ($charge->driver_notes)
            <section class="hinweise">
                <div class="klein-titel">Hinweise für den Fahrer</div>
                <p>{{ $charge->driver_notes }}</p>
            </section>
        @endif

        <section>
            <div class="klein-titel" style="margin-bottom:8px">Fuhren</div>
            <table>
                <thead>
                    <tr><th style="width:18%">Datum</th><th style="width:22%">Kennzeichen</th><th style="width:25%">Wiegeschein-Nr.</th><th>Bemerkung</th></tr>
                </thead>
                <tbody>
                    @for ($i = 0; $i < 8; $i++)
                        <tr><td></td><td></td><td></td><td></td></tr>
                    @endfor
                </tbody>
            </table>
        </section>

        <footer class="fuss">
            <span>{{ config('stoffstrom.firma.name') }} · {{ config('stoffstrom.firma.telefon') }} · {{ config('stoffstrom.firma.email') }}</span>
            <span>Ausdruck vom {{ now()->format('d.m.Y') }}</span>
        </footer>
    </main>
</body>
</html>
