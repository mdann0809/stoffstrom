@extends('layouts.app')

@use('App\Enums\HeapKind')
@use('App\Enums\HeapStatus')

@section('titel', $heap->label())

@section('inhalt')
    <nav class="pfad" aria-label="Pfad">
        <a href="{{ route('sammelhaufwerke.index') }}">Sammelhaufwerke</a><span>›</span>
        <span style="color:var(--text); font-weight:600">{{ $heap->code() }}</span>
    </nav>

    <div class="seitenkopf" style="align-items:flex-start">
        <div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px">
                <h1>{{ $heap->label() }}</h1>
                <x-status :status="$heap->status" />
            </div>
            <p class="untertitel">{{ $heap->kind->label() }} · Grube Linden</p>
        </div>
        @can('verwalten')
            <div class="formular-knoepfe">
                <a href="{{ route('sammelhaufwerke.edit', $heap) }}" class="knopf">Bearbeiten</a>
            </div>
        @endcan
    </div>

    {{-- ---------- Statusleiste ---------- --}}
    <ol class="statusleiste" aria-label="Statusablauf Haufwerk">
        @foreach (HeapStatus::flow() as $step)
            @if ($heap->status === HeapStatus::Rejected && $step === HeapStatus::Released)
                @continue
            @elseif ($step->step() < $heap->status->step())
                <li class="erledigt">✓ {{ $step->label() }}</li>
            @elseif ($step === $heap->status)
                <li class="aktuell" aria-current="step">● {{ $step->label() }}</li>
            @else
                <li>{{ $step->label() }}</li>
            @endif
        @endforeach
        @if ($heap->status === HeapStatus::Rejected)
            <li class="abgelehnt" aria-current="step">● Annahme verweigert</li>
        @elseif (! $heap->status->isFinal())
            <li>oder: Annahme verweigert</li>
        @endif
    </ol>

    @if ($heap->resultTooHigh())
        <div class="warnung warnung-rot" role="alert">
            <div>
                <div class="warnung-titel">Ergebnis liegt über der Annahmegrenze</div>
                <div class="warnung-text">Ergebnis {{ $heap->resultClassification->name }} – Grube Linden nimmt nur bis {{ $linden?->maxClassification?->name }} an.</div>
            </div>
        </div>
    @endif

    <div class="zweispaltig">
        <div class="haupt">
            {{-- ---------- Daten ---------- --}}
            <section class="karte">
                <h2>Haufwerk</h2>
                <dl class="daten">
                    <div><dt>Art</dt><dd>{{ $heap->kind->label() }}</dd></div>
                    <div><dt>Lagerfläche</dt><dd>{{ $heap->area ?: '–' }}</dd></div>
                    <div>
                        <dt>Standort</dt>
                        <dd>@if ($heap->mapUrl())<a href="{{ $heap->mapUrl() }}" target="_blank" rel="noopener">{{ \App\Support\GeoPoint::label($heap->latitude, $heap->longitude) }} · auf Karte zeigen</a>@else – @endif</dd>
                    </div>
                    <div>
                        <dt>Menge</dt>
                        <dd>{{ $heap->quantityLabel() }}@if ($heap->quantity_as_of) <span class="klein-grau">· laut WaWi, Stand {{ $heap->quantity_as_of->format('d.m.Y') }}</span>@endif</dd>
                    </div>
                    <div><dt>Startdatum</dt><dd>{{ $heap->started_on?->format('d.m.Y') ?? '–' }}</dd></div>
                    <div><dt>Abgeschlossen (zur Beprobung)</dt><dd>{{ $heap->closed_on?->format('d.m.Y') ?? '–' }}</dd></div>
                    <div><dt>Probenahme</dt><dd>{{ collect([$heap->sampling_by, $heap->sampling_date?->format('d.m.Y')])->filter()->join(' · ') ?: '–' }}</dd></div>
                    <div>
                        <dt>Ergebnis</dt>
                        <dd>
                            {{ $heap->resultClassification?->name ?? '– noch offen –' }}
                            @if ($heap->result_notes) <div class="klein-grau" style="font-weight:400; white-space:pre-line">{{ $heap->result_notes }}</div> @endif
                        </dd>
                    </div>
                    @if ($heap->followUpCharge)
                        <div><dt>Folge-Charge</dt><dd><a href="{{ route('chargen.show', $heap->followUpCharge) }}">{{ $heap->followUpCharge->number }}</a></dd></div>
                    @endif
                </dl>
                @if ($heap->kind === HeapKind::SmallDeliveries)
                    <div style="margin-top:16px">
                        <div class="haufwerk-menge"><span class="klein-grau">Füllstand</span><span class="klein-grau">Ziel ca. 500–1.000 t</span></div>
                        <div class="fuellstand" role="img" aria-label="Füllstand {{ $heap->fillPercent() }} Prozent"><div style="width: {{ $heap->fillPercent() }}%"></div></div>
                    </div>
                @endif
                @if ($heap->notes)
                    <div style="margin-top:16px">
                        <div class="klein-grau" style="font-weight:500">Notizen</div>
                        <p style="margin:3px 0 0; white-space:pre-line">{{ $heap->notes }}</p>
                    </div>
                @endif
            </section>

            {{-- ---------- Ablauf / Aktionen ---------- --}}
            @can('verwalten')
                <section class="karte" id="ablauf">
                    <h2>Ablauf</h2>
                    <x-fehlerliste />

                    @if ($heap->status === HeapStatus::Filling)
                        <p style="margin:0 0 12px">Ist das Haufwerk voll bzw. fertig angeliefert, schließt du es ab. Danach wird es beprobt.</p>
                        <form method="POST" action="{{ route('sammelhaufwerke.status', $heap) }}">
                            @csrf
                            <input type="hidden" name="status" value="to_sample">
                            <button type="submit" class="knopf knopf-primaer">Abschließen → Zur Beprobung</button>
                        </form>
                    @elseif ($heap->status === HeapStatus::ToSample)
                        <p style="margin:0 0 12px">Ist die Probe genommen, trag hier Labor und Datum ein. Das Ergebnis kommt später.</p>
                        <form method="POST" action="{{ route('sammelhaufwerke.status', $heap) }}" class="formular">
                            @csrf
                            <input type="hidden" name="status" value="sampled">
                            <div class="feld-reihe">
                                <x-feld name="sampling_by" id="s_sampling_by" label="Gutachter / Labor" :value="$heap->sampling_by" />
                                <x-feld name="sampling_date" id="s_sampling_date" label="Datum der Probenahme" type="date" :value="($heap->sampling_date ?? today())->format('Y-m-d')" />
                            </div>
                            <div><button type="submit" class="knopf knopf-primaer">Beprobung erfolgt</button></div>
                        </form>
                    @endif

                    @if (in_array($heap->status, [HeapStatus::ToSample, HeapStatus::Sampled], true))
                        <div class="ablauf-wahl" @if ($heap->status === HeapStatus::ToSample) style="margin-top:20px" @endif>
                            <form method="POST" action="{{ route('sammelhaufwerke.freigeben', $heap) }}" enctype="multipart/form-data" class="ablauf-feld ablauf-gut formular">
                                @csrf
                                <div class="ablauf-titel">Analytik passt (bis {{ $linden?->maxClassification?->name ?? '–' }})</div>
                                <p style="margin:0">Prüfbericht hochladen und das Haufwerk zur endgültigen Verfüllung in der Grube Linden freigeben.</p>
                                <div class="feld">
                                    <label for="rel_files">Prüfbericht (Analytik)</label>
                                    <input id="rel_files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.heic,.eml,.msg,.doc,.docx,.xls,.xlsx">
                                    @if ($heap->documents->isNotEmpty()) <span class="hilfe">Schon hochgeladen: {{ $heap->documents->pluck('original_name')->join(', ') }}</span> @endif
                                </div>
                                @include('sammelhaufwerke._ergebnis', ['prefix' => 'rel'])
                                <div><button type="submit" class="knopf knopf-ok">Analytik hochladen &amp; freigeben</button></div>
                            </form>

                            <form method="POST" action="{{ route('sammelhaufwerke.ablehnen', $heap) }}" enctype="multipart/form-data" class="ablauf-feld ablauf-schlecht formular"
                                  data-frage="Annahme für Haufwerk {{ $heap->code() }} wirklich verweigern?" onsubmit="return confirm(this.dataset.frage)">
                                @csrf
                                <div class="ablauf-titel">Analytik passt nicht</div>
                                <p style="margin:0">Annahme wird verweigert, der Kunde holt das Material ab. Auf Wunsch bieten wir Verladung, Transport und Entsorgung bei einem anderen Anbieter an (Folge-Charge).</p>
                                <div class="feld">
                                    <label for="rej_files">Prüfbericht (optional)</label>
                                    <input id="rej_files" name="files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.heic,.eml,.msg,.doc,.docx,.xls,.xlsx">
                                </div>
                                @include('sammelhaufwerke._ergebnis', ['prefix' => 'rej'])
                                <div><button type="submit" class="knopf knopf-gefahr-voll">Annahme verweigern</button></div>
                            </form>
                        </div>
                    @endif

                    @if ($heap->status === HeapStatus::Released)
                        <p class="check-ok" style="margin:0">✓ Freigegeben zur Verfüllung – Ergebnis {{ $heap->resultClassification?->name }}.</p>
                    @endif

                    @if ($heap->status === HeapStatus::Rejected)
                        <p style="margin:0 0 12px; color:var(--fehler-text); font-weight:600">✗ Annahme verweigert – Ergebnis {{ $heap->resultClassification?->name }}.</p>
                        @if ($heap->followUpCharge)
                            <a href="{{ route('chargen.show', $heap->followUpCharge) }}" class="knopf">Zur Folge-Charge {{ $heap->followUpCharge->number }}</a>
                        @else
                            <form method="POST" action="{{ route('sammelhaufwerke.folgecharge', $heap) }}">
                                @csrf
                                <button type="submit" class="knopf knopf-gefahr-voll">Folge-Charge Fremdentsorgung anlegen</button>
                                <span class="hilfe" style="display:block; margin-top:6px">
                                    @if ($heap->kind === HeapKind::SingleCharge)
                                        Kunde, Baustelle und Material werden aus Charge {{ $heap->charge?->number }} übernommen. Ziel offen, Status „Anfrage Entsorger“.
                                    @else
                                        Kleinanlieferungen: Die Folge-Charge läuft auf den Kunden „Kieswerk Rauscheröd (intern)“. Ziel offen, Status „Anfrage Entsorger“.
                                    @endif
                                </span>
                            </form>
                        @endif
                    @endif
                </section>
            @endcan

            {{-- ---------- Dokumente ---------- --}}
            <section class="karte" id="dokumente">
                <h2>Prüfberichte / Dokumente</h2>
                @if ($heap->documents->isEmpty())
                    <p class="klein-grau" style="margin:0">Noch kein Dokument.</p>
                @else
                    <ul class="unterpunkte">
                        @foreach ($heap->documents as $doc)
                            <li>
                                <div>
                                    <a href="{{ route('sammelhaufwerke.dokumente.show', $doc) }}" target="_blank" rel="noopener"><strong>{{ $doc->original_name }}</strong></a>
                                    <div class="klein-grau">{{ $doc->created_at->format('d.m.Y H:i') }}</div>
                                </div>
                                @can('verwalten')
                                    <form method="POST" action="{{ route('sammelhaufwerke.dokumente.destroy', $doc) }}"
                                          data-frage="„{{ $doc->original_name }}“ wirklich entfernen?" onsubmit="return confirm(this.dataset.frage)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="knopf knopf-klein knopf-gefahr">Entfernen</button>
                                    </form>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif
                @can('verwalten')
                    <form method="POST" action="{{ route('sammelhaufwerke.dokumente.store', $heap) }}" enctype="multipart/form-data" class="feld-reihe" style="margin-top:14px; align-items:end">
                        @csrf
                        <div class="feld">
                            <label for="doc_files">Weiteres Dokument hochladen</label>
                            <input id="doc_files" name="files[]" type="file" multiple>
                        </div>
                        <div><button type="submit" class="knopf">Hochladen</button></div>
                    </form>
                @endcan
            </section>
        </div>

        {{-- ---------- Zugeordnete Chargen ---------- --}}
        <aside class="seite karte">
            <h2>Zugeordnete Chargen</h2>
            @if ($assigned->isEmpty())
                <p class="klein-grau" style="margin:0">Noch keine. Chargen ordnest du auf der Charge unter „Lagerorte → Sammelhaufwerk“ zu.</p>
            @else
                <ul class="unterpunkte">
                    @foreach ($assigned as $charge)
                        <li>
                            <div>
                                <a href="{{ route('chargen.show', $charge) }}"><strong>{{ $charge->number }}</strong></a> · {{ $charge->material }}
                                <div class="klein-grau">{{ $charge->siteLabel() }} — {{ $charge->customer->nameWithNumber() }}</div>
                            </div>
                            <x-status :status="$charge->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
            <hr class="trenner" style="margin:18px 0 14px">
            <a href="{{ route('protokoll', ['sammelhaufwerk', $heap->id]) }}" style="font-size:13px">Änderungsprotokoll anzeigen</a>
            @can('verwalten')
                @if ($assigned->isEmpty())
                    <form method="POST" action="{{ route('sammelhaufwerke.destroy', $heap) }}" style="margin-top:14px"
                          data-frage="{{ $heap->label() }} in den Papierkorb legen?" onsubmit="return confirm(this.dataset.frage)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="knopf knopf-klein knopf-gefahr">Haufwerk löschen (Papierkorb)</button>
                    </form>
                @endif
            @endcan
        </aside>
    </div>
@endsection
