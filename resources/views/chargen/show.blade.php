@extends('layouts.app')

@use('App\Enums\ChargeStatus')
@use('App\Enums\DocumentCategory')
@use('App\Enums\LocationType')
@php
    $customer = $charge->customer;
    $site = $charge->constructionSite;
    $target = $charge->disposalSite;
    $maxClass = $target?->maxFor($charge->classification);
    $currentStep = $charge->status->step();
    // Checkliste der Unterlagen in der Reihenfolge des Vorgangs (ohne Foto/Sonstiges):
    // [Kategorie, Pflicht-Hinweis oder null, Grund "entfällt" oder null]
    $needed = [];
    foreach (DocumentCategory::cases() as $cat) {
        if (in_array($cat, [DocumentCategory::Photo, DocumentCategory::Other, DocumentCategory::FinalReport], true)) {
            continue;
        }
        // Grundlegende Charakterisierung nur bei DK 0 bis DK III (Mike, 24.11.2026) – außer sie hängt schon dran
        if ($cat === DocumentCategory::Characterization && ! $charge->needsCharacterization()
            && $charge->documents->where('category', $cat)->isEmpty()) {
            continue;
        }
        // Kosten der Deklaration: freiwillig, daher nur anzeigen, wenn etwas abgelegt ist (Mike, 03.12.2026)
        if ($cat === DocumentCategory::AnalysisCost && $charge->documents->where('category', $cat)->isEmpty()) {
            continue;
        }
        $required = match ($cat) {
            DocumentCategory::Analysis => $target?->requires_analysis ? 'Pflicht für '.$target->name : null,
            DocumentCategory::Ve => $target?->requires_ve ? 'Pflicht für '.$target->name : null,
            default => null,
        };
        $skip = $charge->documentSkipReason($cat);
        // Analytik über ein Sammelhaufwerk (Kap. 5.2): keine eigene Analytik nötig
        if ($cat === DocumentCategory::Analysis && $charge->isAssignedToCollectionHeap()) {
            $required = null;
            $skip = 'kommt über '.collect($charge->heaps())->map->label()->join(', ');
        }
        $needed[] = [$cat, $required, $required ? null : $skip];
    }
@endphp

@section('titel', $charge->number)

@section('inhalt')
    {{-- ---------- Pfad und Kopf ---------- --}}
    <nav class="pfad" aria-label="Pfad">
        <a href="{{ route('start') }}">Chargen</a><span>›</span>
        <a href="{{ route('kunden.show', $customer) }}">{{ $customer->nameWithNumber() }}</a><span>›</span>
        @if ($site)<a href="{{ route('baustellen.show', $site) }}">{{ $site->nameWithNumber() }}</a><span>›</span>@endif
        <span style="color:var(--text); font-weight:600">{{ $charge->number }}</span>
    </nav>

    <div class="seitenkopf" style="align-items:flex-start">
        <div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px">
                <h1>{{ $charge->material }}</h1>
                <x-status :status="$charge->status" />
            </div>
            <p class="untertitel">
                {{ $charge->number }} ·
                {{ $customer->name }} <strong class="nummer">{{ $customer->displayNumber() }}</strong> ·
                @if ($site){{ $site->name }} <strong class="nummer">{{ $site->displayNumber() }}</strong>@else ohne Baustelle @endif
            </p>
        </div>
        <div class="formular-knoepfe">
            <a href="{{ route('chargen.steckbrief', $charge) }}" class="knopf">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"></rect><path d="M11 18h2"></path></svg>
                Steckbrief
            </a>
            @can('verwalten')
                <a href="{{ route('chargen.edit', $charge) }}" class="knopf">Bearbeiten</a>
                {{-- Status ändern: kleines Fenster direkt unter dem Knopf (Mike, 25.11.2026) --}}
                <details class="status-fenster" id="status-aendern" data-klappfenster @if ($errors->has('status')) open @endif>
                    <summary class="knopf knopf-primaer">Status ändern</summary>
                    <div class="status-fenster-inhalt" role="dialog" aria-label="Status ändern">
                        @error('status')
                            <div class="meldung meldung-fehler" role="alert">{{ $message }}</div>
                        @enderror
                        <form method="POST" action="{{ route('chargen.status', $charge) }}" class="formular" style="gap:12px">
                            @csrf
                            <div class="feld">
                                <label for="status">Neuer Status</label>
                                <select id="status" name="status">
                                    @foreach (ChargeStatus::cases() as $option)
                                        @continue($charge->stepSkipReason($option) !== null && $option !== $charge->status)
                                        <option value="{{ $option->value }}" @selected($option === $charge->status)>
                                            {{ $option->label() }}{{ $option->needsRelease() && $releaseBlocked ? ' (gesperrt: Angaben fehlen)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="feld" data-show-when="status=not_ordered">
                                <label for="not_ordered_reason">Grund (optional)</label>
                                <input id="not_ordered_reason" name="not_ordered_reason" type="text" placeholder="z. B. zu teuer, anderer Entsorger" maxlength="255">
                            </div>
                            <span class="hilfe">„Freigegeben“ und später erst, wenn VE/Analytik (je nach Ziel) da sind und die Ausführung feststeht.@if ($charge->greenfield) Probenahme und Deklaration entfallen (Z0 „grüne Wiese“).@endif @if ($charge->isOwnDisposal()) Anfrage und Angebot beim Entsorger entfallen – bei {{ $charge->classification->name }} sind wir selbst der Entsorger.@endif</span>
                            <div><button type="submit" class="knopf knopf-primaer">Status speichern</button></div>
                        </form>
                        @if ($charge->status === ChargeStatus::NotOrdered)
                            <form method="POST" action="{{ route('chargen.reaktivieren', $charge) }}">
                                @csrf
                                <button type="submit" class="knopf">Reaktivieren (zurück auf den Status davor)</button>
                            </form>
                        @endif
                        <hr class="trenner">
                        <form method="POST" action="{{ route('chargen.destroy', $charge) }}"
                              data-frage="Charge {{ $charge->number }} in den Papierkorb legen? Sie lässt sich dort wiederherstellen."
                              onsubmit="return confirm(this.dataset.frage)">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="knopf knopf-klein knopf-gefahr">Charge löschen (Papierkorb)</button>
                        </form>
                    </div>
                </details>
            @endcan
        </div>
    </div>

    {{-- ---------- Fortschritt (Übersichtlichkeit, Mike 10.12.2026): kompakter Balken statt 14 Knöpfe,
         die vollständige Liste zum Aufklappen ---------- --}}
    @php
        $flowSteps = collect(ChargeStatus::flow())->filter(fn ($s) => $s === $charge->status || $charge->stepSkipReason($s) === null)->values();
        $flowIndex = $flowSteps->search($charge->status);
        $nextStep = $flowIndex !== false ? $flowSteps->get($flowIndex + 1) : null;
    @endphp
    <details class="fortschritt">
        <summary>
            <span class="fortschritt-balken" aria-hidden="true">
                @foreach ($flowSteps as $i => $s)
                    <span @class(['erledigt' => $flowIndex !== false && $i < $flowIndex, 'aktuell' => $i === $flowIndex])></span>
                @endforeach
            </span>
            <span class="fortschritt-text">
                @if ($charge->status === ChargeStatus::NotOrdered)
                    <strong>Nicht beauftragt</strong>{{ $charge->not_ordered_reason ? ': '.$charge->not_ordered_reason : '' }}
                @else
                    Schritt {{ $flowIndex + 1 }} von {{ $flowSteps->count() }}: <strong>{{ $charge->status->label() }}</strong>
                    @if ($nextStep) <span class="klein-grau">· als Nächstes: {{ $nextStep->label() }}</span> @endif
                @endif
                <span class="fortschritt-mehr">alle Schritte</span>
            </span>
        </summary>
    <ol class="statusleiste" aria-label="Statusverlauf">
        @foreach (ChargeStatus::flow() as $step)
            @if ($charge->status === ChargeStatus::NotOrdered)
                <li @class(['entfaellt' => $charge->stepSkipReason($step) !== null])>{{ $step->label() }}</li>
            @elseif (($skip = $charge->stepSkipReason($step)) !== null && $step !== $charge->status)
                <li class="entfaellt" title="entfällt: {{ $skip }}">{{ $step->label() }} (entfällt)</li>
            @elseif ($step->step() < $currentStep)
                <li class="erledigt">✓ {{ $step->label() }}</li>
            @elseif ($step === $charge->status)
                <li class="aktuell" aria-current="step">● {{ $step->label() }}</li>
            @else
                <li>{{ $step->label() }}</li>
            @endif
        @endforeach
        @if ($charge->status === ChargeStatus::NotOrdered)
            <li class="archiv" aria-current="step">● Nicht beauftragt{{ $charge->not_ordered_reason ? ': '.$charge->not_ordered_reason : '' }}</li>
        @endif
    </ol>
    </details>

    {{-- ---------- Warnhinweise (Kap. 5.2 / 5.4 / 5.5) ---------- --}}
    @foreach ($problems as $problem)
        <div class="warnung warnung-rot" role="alert">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l10 18H2z"></path><path d="M12 10v5M12 18v.01"></path></svg>
            <div>
                <div class="warnung-titel">{{ $problem['title'] }}</div>
                <div class="warnung-text">{{ $problem['text'] }}</div>
            </div>
            @can('verwalten')
                @if (in_array($problem['key'], ['ve', 'analysis']))
                    <a href="{{ route('chargen.show', ['charge' => $charge, 'kategorie' => $problem['key'] === 've' ? 've' : 'analysis']) }}#dokumente"
                       class="knopf" style="background:#8a1c1c; border-color:#8a1c1c; color:#fff">
                        {{ $problem['key'] === 've' ? 'VE hochladen' : 'Analytik hochladen' }}
                    </a>
                @else
                    <a href="{{ route('chargen.edit', $charge) }}" class="knopf" style="background:#8a1c1c; border-color:#8a1c1c; color:#fff">Jetzt eintragen</a>
                @endif
            @endcan
        </div>
    @endforeach

    @if ($classificationTooHigh)
        <div class="warnung warnung-rot" role="alert">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3l10 18H2z"></path><path d="M12 10v5M12 18v.01"></path></svg>
            <div>
                <div class="warnung-titel">Einstufung passt nicht zum Ziel</div>
                <div class="warnung-text">
                    Die Charge ist als <strong>{{ $charge->classification->name }}</strong> eingestuft,
                    {{ $target->name }} nimmt nur bis <strong>{{ $maxClass->name }}</strong> an.
                </div>
            </div>
        </div>
    @endif

    @if ($avvHint)
        <div class="warnung warnung-gelb" role="status">
            <div>
                <div class="warnung-titel">AVV-Schlüssel und Einstufung prüfen</div>
                <div class="warnung-text">{{ $avvHint }}</div>
            </div>
        </div>
    @endif

    @foreach ($containerConflicts as $containerNumber => $otherCharges)
        <div class="warnung warnung-gelb" role="status">
            <div>
                <div class="warnung-titel">Container {{ $containerNumber }} hängt auch an einer anderen offenen Charge</div>
                <div class="warnung-text">Ebenfalls eingetragen bei: {{ implode(', ', $otherCharges) }}. Bitte prüfen.</div>
            </div>
        </div>
    @endforeach

    {{-- ---------- Reiter (Mike, 10.12.2026): Übersicht · Dokumente · Fotos · Verlauf.
         Am PC steht der Verlauf immer rechts daneben (Wunsch 7), der Reiter „Verlauf“ gibt es nur am Handy/iPad hochkant. ---------- --}}
    @php
        $verlaufFehler = $errors->hasAny(['type', 'body', 'phone_partner', 'phone_at', 'phone_topic', 'mail_file', 'wa_files', 'wa_files.*', 'wa_partner', 'wa_at', 'ev_photos', 'ev_photos.*']);
        $startReiter = $errors->hasAny(['files', 'files.*', 'category']) || request()->filled('kategorie') ? 'dokumente' : ($verlaufFehler ? 'verlauf' : 'uebersicht');
        $fotoZahl = $charge->documents->where('category', DocumentCategory::Photo)->count();
        $dokZahl = $charge->documents->whereNotIn('category', [DocumentCategory::Photo])->count();
    @endphp
    <nav class="reiter" data-reiter-leiste data-start="{{ $startReiter }}" aria-label="Bereiche der Charge" hidden>
        <button type="button" data-reiter-knopf="uebersicht">Übersicht</button>
        <button type="button" data-reiter-knopf="dokumente">Dokumente @if ($dokZahl)<span class="reiter-zahl">{{ $dokZahl }}</span>@endif</button>
        <button type="button" data-reiter-knopf="fotos">Fotos @if ($fotoZahl)<span class="reiter-zahl">{{ $fotoZahl }}</span>@endif</button>
        <button type="button" data-reiter-knopf="verlauf" class="reiter-nur-schmal">Verlauf <span class="reiter-zahl">{{ $charge->events->count() }}</span></button>
    </nav>

    <div class="zweispaltig zweispaltig-verlauf">
        <div class="haupt">
            <div data-reiter="uebersicht" class="reiter-bereich">
            {{-- ---------- Stammdaten ---------- --}}
            <section class="karte">
                <h2>Stammdaten</h2>
                <dl class="daten">
                    <div><dt>Kunde</dt><dd><a href="{{ route('kunden.show', $customer) }}">{{ $customer->name }} <span class="nummer">{{ $customer->displayNumber() }}</span></a></dd></div>
                    <div><dt>Baustelle</dt><dd>@if ($site)<a href="{{ route('baustellen.show', $site) }}">{{ $site->name }} <span class="nummer">{{ $site->displayNumber() }}</span></a>@else ohne Baustelle – Abholung beim Kunden{{ $customer->addressLine() ? ': '.$customer->addressLine() : '' }}@endif</dd></div>
                    {{-- Nur ausgefüllte Angaben zeigen, der Rest steht kurz unter „Noch offen“ (Mike, 10.12.2026) --}}
                    @php($offen = [])
                    @if ($charge->commercialContact)
                        <div><dt>Kaufm. Ansprechpartner</dt><dd>{{ $charge->commercialContact->labelWithPhone() }}</dd></div>
                    @endif
                    @if ($charge->contact)
                        <div><dt>Kontakt vor Ort</dt><dd>{{ $charge->contact->labelWithPhone() }}</dd></div>
                    @else
                        @php($offen[] = 'Kontakt vor Ort')
                    @endif
                    @if ($charge->quantity !== null)
                        <div><dt>Menge geplant</dt><dd>{{ $charge->quantityLabel() }}</dd></div>
                    @else
                        @php($offen[] = 'Menge')
                    @endif
                    @if ($charge->wasteCode)
                        <div><dt>Abfallschlüssel (AVV)</dt><dd>{{ $charge->wasteCode->displayCode().' – '.$charge->wasteCode->description }}</dd></div>
                    @else
                        @php($offen[] = 'AVV-Schlüssel')
                    @endif
                    @if ($charge->classification)
                        <div><dt>Einstufung</dt><dd>{{ $charge->classification->name }}</dd></div>
                    @else
                        @php($offen[] = 'Einstufung')
                    @endif
                    @if ($charge->greenfield)
                        <div><dt>Probenahme</dt><dd>entfällt – Z0 „grüne Wiese“</dd></div>
                    @elseif ($charge->sampling_by || $charge->sampling_date)
                        <div><dt>Probenahme</dt><dd>{{ collect([$charge->sampling_by, $charge->sampling_date?->format('d.m.Y')])->filter()->join(' · ') }}</dd></div>
                    @endif
                    @if ($charge->isHazardous())
                        <div><dt>Gefährlicher Abfall</dt><dd><span class="pill pill-rot">Ja</span> Nachweis-Nr.: {{ $charge->disposal_proof_number ?: 'fehlt' }}</dd></div>
                    @endif
                    @if ($charge->execution_type)
                        <div><dt>Ausführung</dt><dd>{{ $charge->execution_type->label() }}</dd></div>
                    @else
                        @php($offen[] = 'Ausführung')
                    @endif
                    @if ($charge->scheduled_date)
                        <div><dt>Termin</dt><dd>{{ $charge->scheduleLabel() }}</dd></div>
                    @endif
                    @if ($charge->follow_up_date)
                        <div>
                            <dt>Wiedervorlage</dt>
                            <dd>
                                {{ $charge->follow_up_date->format('d.m.Y') }}
                                @if ($charge->isFollowUpDue()) <span class="hinweis hinweis-info">fällig</span> @endif
                            </dd>
                        </div>
                    @endif
                </dl>
                @if ($offen && ! $charge->status->isArchived())
                    <p class="noch-offen">
                        Noch offen: {{ implode(' · ', $offen) }}
                        @can('verwalten') · <a href="{{ route('chargen.edit', $charge) }}">eintragen</a> @endcan
                    </p>
                @endif
                @if ($charge->driver_notes)
                    <div style="margin-top:16px">
                        <div class="klein-grau" style="font-weight:500">Hinweise für Fahrer</div>
                        <p style="margin:3px 0 0; white-space:pre-line">{{ $charge->driver_notes }}</p>
                    </div>
                @endif
            </section>

            <div class="spalten-2">
                {{-- ---------- Ziel ---------- --}}
                <section class="karte">
                    <h2>Ziel</h2>
                    @if ($target)
                        <div class="klein-grau">Entsorgungsstelle</div>
                        <div style="font-size:15px; font-weight:600">{{ $target->name }}{{ $target->type ? ' · '.$target->type : '' }}</div>
                        <div class="klein-grau" style="margin-top:12px">Betreiber</div>
                        <div>{{ $target->operator?->name ?? '–' }}</div>
                        <div style="margin-top:14px">
                            @if (! $maxClass)
                                <span class="klein-grau">Keine Einstufungsgrenze hinterlegt.</span>
                            @elseif (! $charge->classification)
                                <span class="klein-grau">Annahme bis {{ $maxClass->name }} – Einstufung der Charge noch offen.</span>
                            @elseif ($classificationTooHigh)
                                <span class="check-warn">✗ Einstufung {{ $charge->classification->name }} liegt über {{ $maxClass->name }}</span>
                            @else
                                <span class="check-ok">✓ Einstufung {{ $charge->classification->name }} passt (Annahme bis {{ $maxClass->name }})</span>
                            @endif
                        </div>
                    @else
                        <p class="klein-grau" style="margin:0">Noch kein Ziel gewählt.</p>
                    @endif
                </section>

                {{-- ---------- Lagerorte ---------- --}}
                <section class="karte">
                    <h2>Lagerorte</h2>
                    @if ($charge->locations->isEmpty())
                        <p class="klein-grau" style="margin:0 0 12px">Noch kein Lagerort eingetragen.</p>
                    @else
                        <ul class="unterpunkte" style="margin-bottom:12px">
                            @foreach ($charge->locations as $location)
                                <li>
                                    @if ($location->type === LocationType::Heap && $location->heap)
                                        <span>
                                            <a href="{{ route('sammelhaufwerke.show', $location->heap) }}">{{ $location->label() }}</a>
                                            <x-status :status="$location->heap->status" />
                                            @if ($location->heap->resultClassification)
                                                <span class="klein-grau">· Ergebnis {{ $location->heap->resultClassification->name }}</span>
                                            @endif
                                        </span>
                                    @else
                                        <span>{{ $location->label() }}</span>
                                    @endif
                                    {{-- Standort (Mike, 10.12.2026): eigener GPS-Punkt oder der des Sammelhaufwerks --}}
                                    @if ($location->mapUrl())
                                        <a href="{{ $location->mapUrl() }}" target="_blank" rel="noopener" class="klein-grau">📍 {{ \App\Support\GeoPoint::label(...$location->position()) }} · Karte</a>
                                    @elseif ($location->hasOwnPosition())
                                        <span class="klein-grau">kein GPS-Standort</span>
                                    @endif
                                    @can('verwalten')
                                        <details class="aufklapp" @if ($errors->has('geo') && old('_lagerort') === (string) $location->id) open @endif>
                                            <summary class="knopf knopf-klein">Bearbeiten</summary>
                                            <div class="aufklapp-inhalt">
                                            <form method="POST" action="{{ route('chargen.lagerorte.update', [$charge, $location]) }}" class="formular">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="_lagerort" value="{{ $location->id }}">
                                                <x-feld name="description" id="loc_description_{{ $location->id }}" label="Ortsbeschreibung / Adresse" :value="$location->description" />
                                                @if ($location->hasOwnPosition())
                                                    <x-standort id="loc_geo_{{ $location->id }}" :lat="$location->latitude" :lng="$location->longitude" :aktiv="old('_lagerort') === (string) $location->id" />
                                                @elseif ($location->type === LocationType::Heap)
                                                    <span class="hilfe">Den Standort trägst du beim Sammelhaufwerk ein, er gilt für alle Chargen darin.</span>
                                                @endif
                                                <div><button type="submit" class="knopf knopf-primaer">Speichern</button></div>
                                            </form>
                                            <hr class="trenner">
                                            {{-- Entfernen steckt jetzt im Bearbeiten-Fenster (weniger Knöpfe, Mike 10.12.2026) --}}
                                            <form method="POST" action="{{ route('chargen.lagerorte.destroy', [$charge, $location]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="knopf knopf-klein knopf-gefahr">Lagerort entfernen</button>
                                            </form>
                                            </div>
                                        </details>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @can('verwalten')
                        <details class="aufklapp" @if ($errors->has('type') || $errors->has('container_id') || $errors->has('collection_heap_id') || ($errors->has('geo') && old('_lagerort') === 'neu')) open @endif>
                            <summary class="knopf knopf-klein">+ Lagerort hinzufügen</summary>
                            <form method="POST" action="{{ route('chargen.lagerorte.store', $charge) }}" class="formular aufklapp-inhalt">
                                @csrf
                                <input type="hidden" name="_lagerort" value="neu">
                                <div class="feld">
                                    <label for="type">Art</label>
                                    <select id="type" name="type">
                                        @foreach (LocationType::options() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="feld" data-show-when="type=container">
                                    <label for="container_id">Container</label>
                                    <select id="container_id" name="container_id">
                                        <option value="">– bitte wählen –</option>
                                        @foreach ($containers as $container)
                                            @php($belegtMit = $container->currentOccupancy?->charge_id && $container->currentOccupancy->charge_id !== $charge->id ? ($container->currentOccupancy->charge?->number ?? 'anderer Charge') : null)
                                            <option value="{{ $container->id }}" @disabled($belegtMit)>
                                                {{ $container->label() }} · {{ $belegtMit ? 'belegt mit '.$belegtMit : ($container->currentOccupancy ? 'belegt, Charge unbekannt' : $container->status->label()) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($containers->isEmpty())
                                        <span class="hilfe">Noch keine Container angelegt: <a href="{{ route('container.create') }}">Container anlegen</a></span>
                                    @endif
                                    @error('container_id') <span class="fehler">{{ $message }}</span> @enderror
                                </div>
                                <div class="feld" data-show-when="type=heap">
                                    <label for="collection_heap_id">Sammelhaufwerk</label>
                                    <select id="collection_heap_id" name="collection_heap_id">
                                        <option value="">– bitte wählen –</option>
                                        @foreach ($openHeaps as $heap)
                                            <option value="{{ $heap->id }}" @selected((string) old('collection_heap_id') === (string) $heap->id)>{{ $heap->code() }} · {{ $heap->kind->label() }} · {{ $heap->status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <span class="hilfe">Ist die Charge einem Sammelhaufwerk zugeordnet, braucht sie keine eigene Analytik (Grube Linden).
                                        @can('verwalten') <a href="{{ route('sammelhaufwerke.create') }}">Neues Sammelhaufwerk anlegen</a> @endcan</span>
                                    @error('collection_heap_id') <span class="fehler">{{ $message }}</span> @enderror
                                </div>
                                <x-feld name="description" id="loc_description" label="Ortsbeschreibung / Adresse (optional)" hilfe="z. B. „Kirchfeld, Ostseite, neben der Einfahrt“ oder „Halle 2“" />
                                {{-- Standort nur für Baustelle extern / Fläche: Container und Sammelhaufwerk haben ihren eigenen --}}
                                <div data-show-when="type=site|area">
                                    <x-standort id="loc_geo" :aktiv="old('_lagerort') === 'neu'" />
                                </div>
                                <div><button type="submit" class="knopf knopf-primaer">Hinzufügen</button></div>
                            </form>
                        </details>
                    @endcan
                </section>
            </div>
            </div>{{-- Ende Reiter Übersicht --}}

            {{-- ---------- Fotos der Charge (Mike, 27.11.2026): alle Dokumente der Kategorie "Foto",
                 auch die Fotos aus Notizen und Telefonnotizen ---------- --}}
            @php($fotos = $charge->documents->where('category', DocumentCategory::Photo)->sortByDesc('created_at'))
            <section class="karte reiter-bereich" id="fotos" data-reiter="fotos">
                <div class="karte-kopf">
                    <h2>Fotos ({{ $fotos->count() }})</h2>
                    @can('verwalten')
                        <form method="POST" action="{{ route('dokumente.store', $charge) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="category" value="{{ DocumentCategory::Photo->value }}">
                            <label class="knopf knopf-klein foto-knopf">
                                <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.heic,.heif,image/*" class="sr-only" data-auto-submit-input>
                                + Fotos hinzufügen
                            </label>
                            <noscript><button type="submit" class="knopf knopf-klein">Hochladen</button></noscript>
                        </form>
                    @endcan
                </div>
                @if ($fotos->isEmpty())
                    <p class="klein-grau" style="margin:0">Noch keine Fotos. Am Handy öffnet „Fotos hinzufügen“ auch direkt die Kamera.</p>
                @else
                    <div class="foto-reihe">
                        @foreach ($fotos as $foto)
                            @if (in_array($foto->mime_type, ['image/jpeg', 'image/png'], true))
                                <a href="{{ route('dokumente.show', $foto) }}" target="_blank" rel="noopener" title="{{ $foto->original_name }} · {{ $foto->created_at->format('d.m.Y H:i') }}">
                                    <img src="{{ route('dokumente.show', $foto) }}" alt="Foto vom {{ $foto->created_at->format('d.m.Y') }}" loading="lazy">
                                </a>
                            @else
                                <a href="{{ route('dokumente.show', $foto) }}" class="klein-grau">📎 {{ $foto->original_name }}</a>
                            @endif
                        @endforeach
                    </div>
                    <p class="klein-grau" style="margin:8px 0 0">Antippen zeigt das Foto groß. Entfernen geht unter Dokumente → „Alle Dateien“.</p>
                @endif
            </section>

            {{-- ---------- Dokumente: Checkliste, alle Dateien, Hochladen ---------- --}}
            <section class="karte reiter-bereich" id="dokumente" data-reiter="dokumente">
                <h2>Dokumente</h2>
                {{-- Abschlussbericht (Mike, 30.11.2026): beim Setzen auf "Abgeschlossen" automatisch, sonst per Knopf --}}
                @php($bericht = $charge->documents->where('category', DocumentCategory::FinalReport)->sortByDesc('created_at')->first())
                @if ($bericht || $charge->status->isArchived() || auth()->user()->can('verwalten'))
                    <div class="abschlussbericht"
                         @can('verwalten')
                             data-abschlussbericht
                             data-grundlage="{{ route('chargen.abschlussbericht.grundlage', $charge) }}"
                             data-speichern="{{ route('chargen.abschlussbericht.store', $charge) }}"
                             data-lib="{{ asset('js/vendor/pdf-lib-1.17.1.min.js') }}"
                             data-token="{{ csrf_token() }}"
                             data-auto="{{ session('abschlussbericht') ? '1' : '0' }}"
                         @endcan>
                        <div>
                            <strong>Abschlussbericht</strong>
                            @if ($bericht)
                                · <a href="{{ route('dokumente.show', $bericht) }}" target="_blank" rel="noopener">{{ $bericht->original_name }}</a>
                                <span class="klein-grau">(erstellt {{ $bericht->created_at->format('d.m.Y H:i') }})</span>
                            @else
                                <span class="klein-grau">· alles in einem PDF, entsteht beim Archivieren automatisch</span>
                            @endif
                        </div>
                        @can('verwalten')
                            <button type="button" class="knopf knopf-klein" data-abschlussbericht-start>{{ $bericht ? 'Neu erstellen' : 'Jetzt erstellen' }}</button>
                        @endcan
                        <div class="abschlussbericht-meldung" data-abschlussbericht-meldung aria-live="polite" hidden></div>
                    </div>
                    @can('verwalten')
                        <script src="{{ asset('js/abschlussbericht.js') }}?v={{ filemtime(public_path('js/abschlussbericht.js')) }}" defer></script>
                    @endcan
                @endif
                {{-- Nur vorhandene, fehlende Pflicht- und entfallene Unterlagen einzeln; der Rest in einer Zeile (Mike, 10.12.2026) --}}
                @php($spaeter = [])
                <ul class="unterpunkte">
                    @foreach ($needed as [$category, $requiredText, $skipped])
                        @php($docs = $charge->documents->where('category', $category))
                        @if ($docs->isEmpty() && ! $skipped && ! $requiredText)
                            @php($spaeter[] = $category->label())
                            @continue
                        @endif
                        <li style="justify-content:flex-start">
                            @if ($docs->isNotEmpty())
                                <span style="width:22px; color:var(--ok-text); font-weight:700">✓</span>
                            @elseif ($skipped)
                                <span style="width:22px; color:var(--text-leise)">–</span>
                            @elseif ($requiredText)
                                <span style="width:22px; color:var(--fehler-text); font-weight:700">✗</span>
                            @else
                                <span style="width:22px; color:var(--text-leise)">–</span>
                            @endif
                            <span style="width:230px; color:var(--text-leise)">{{ $category->label() }}</span>
                            @if ($docs->isNotEmpty())
                                <span>
                                    @foreach ($docs as $doc)
                                        <a href="{{ route('dokumente.show', $doc) }}" target="_blank" rel="noopener">{{ $doc->original_name }}</a>@if (! $loop->last), @endif
                                    @endforeach
                                </span>
                            @elseif ($skipped)
                                <span class="klein-grau">entfällt – {{ $skipped }}</span>
                            @elseif ($requiredText)
                                <span style="color:var(--fehler-text); font-weight:600">fehlt – {{ $requiredText }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($spaeter)
                    <p class="noch-offen">Noch nicht vorhanden: {{ implode(' · ', $spaeter) }}</p>
                @endif

                @if ($charge->documents->isNotEmpty())
                    <details class="aufklapp" style="margin-top:14px">
                        <summary class="knopf knopf-klein">Alle Dateien ({{ $charge->documents->count() }})</summary>
                        <ul class="unterpunkte aufklapp-inhalt">
                            @foreach ($charge->documents->sortBy([fn ($a, $b) => $a->category->position() <=> $b->category->position(), ['created_at', 'asc']]) as $doc)
                                <li>
                                    <div>
                                        <a href="{{ route('dokumente.show', $doc) }}" target="_blank" rel="noopener"><strong>{{ $doc->original_name }}</strong></a>
                                        <div class="klein-grau">
                                            {{ $doc->category->label() }} · {{ $doc->created_at->format('d.m.Y H:i') }}
                                            @if ($doc->size) · {{ number_format($doc->size / 1048576, 1, ',', '.') }} MB @endif
                                        </div>
                                    </div>
                                    @can('verwalten')
                                        <form method="POST" action="{{ route('dokumente.destroy', $doc) }}"
                                              data-frage="„{{ $doc->original_name }}“ wirklich entfernen?" onsubmit="return confirm(this.dataset.frage)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="knopf knopf-klein knopf-gefahr">Entfernen</button>
                                        </form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif

                @can('verwalten')
                    @if ($errors->has('files') || $errors->has('files.*') || $errors->has('category'))
                        <div class="meldung meldung-fehler" role="alert" style="margin-top:14px">
                            {{ $errors->first('files') ?: ($errors->first('category') ?: collect($errors->get('files.*'))->flatten()->first()) }}
                        </div>
                    @endif
                    <form method="POST" action="{{ route('dokumente.store', $charge) }}" enctype="multipart/form-data" class="formular" style="margin-top:14px" data-upload>
                        @csrf
                        <label class="ablage" data-ablage>
                            <input type="file" name="files[]" multiple class="sr-only" data-ablage-input
                                   accept=".pdf,.jpg,.jpeg,.png,.heic,.heif,.eml,.msg,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.txt,.csv,image/*">
                            <strong>Dateien hierher ziehen</strong> oder klicken zum Auswählen
                            <span class="klein-grau" style="display:block" title="PDF, Fotos, E-Mails (.eml/.msg) oder Office, höchstens 20 MB pro Datei. Fotografierte Dokumente (z. B. VE) werden automatisch zu einem PDF, ein Foto pro Seite.">PDF, Fotos, E-Mails oder Office · bis 20 MB · fotografierte Dokumente werden zum PDF</span>
                            <span class="ablage-liste" data-ablage-liste></span>
                        </label>
                        <div class="feld-reihe" style="align-items:end">
                            <div class="feld">
                                <label for="category">Kategorie</label>
                                <select id="category" name="category" required>
                                    @foreach (DocumentCategory::uploadable() as $category)
                                        <option value="{{ $category->value }}" @selected(old('category', request('kategorie', 'other')) === $category->value)>{{ $category->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><button type="submit" class="knopf knopf-primaer">Hochladen</button></div>
                        </div>
                        {{-- Status-Vorschlag passend zur Kategorie (Mike, 25.11.2026): vorab angehakt, abwählbar --}}
                        <div class="status-angebot" data-status-angebot='@json($uploadOffers)' hidden>
                            <label class="haken" data-status-haken>
                                <input type="checkbox" name="set_status" value="1" checked>
                                <span data-status-text></span>
                            </label>
                            <span class="hilfe" data-status-sperre hidden></span>
                        </div>
                    </form>
                @endcan
            </section>

        </div>

        {{-- ---------- Verlauf ---------- --}}
        <aside class="seite karte reiter-bereich reiter-verlauf" id="verlauf" data-reiter="verlauf">
            <h2>Verlauf</h2>

            @can('verwalten')
                @php($verlaufFelder = ['type', 'body', 'phone_partner', 'phone_at', 'phone_topic', 'mail_file','wa_files', 'wa_files.*', 'wa_partner', 'wa_at', 'ev_photos', 'ev_photos.*'])
                @if ($errors->hasAny($verlaufFelder))
                    <div class="meldung meldung-fehler" role="alert" style="margin-bottom:12px">
                        {{ collect($verlaufFelder)->map(fn ($f) => $errors->first($f))->filter()->first() }}
                    </div>
                @endif
                {{-- Eingabe zugeklappt, damit die Einträge oben stehen (Mike, 10.12.2026) --}}
                <details class="aufklapp verlauf-neu" @if ($verlaufFehler) open @endif>
                <summary class="knopf knopf-primaer knopf-klein">+ Neuer Eintrag</summary>
                <form method="POST" action="{{ route('verlauf.store', $charge) }}" enctype="multipart/form-data" class="formular aufklapp-inhalt" style="gap:12px">
                    @csrf
                    <div class="feld">
                        <label for="ev_type">Art</label>
                        <select id="ev_type" name="type">
                            <option value="phone" @selected(old('type', 'phone') === 'phone')>Telefonnotiz</option>
                            <option value="note" @selected(old('type') === 'note')>Notiz</option>
                            <option value="email" @selected(old('type') === 'email')>E-Mail</option>
                            <option value="whatsapp" @selected(old('type') === 'whatsapp')>WhatsApp (Screenshot)</option>
                        </select>
                    </div>

                    <div data-show-when="type=whatsapp" class="formular" style="gap:12px">
                        <div class="feld">
                            <label for="wa_files">Screenshot(s) der Nachricht</label>
                            <input id="wa_files" name="wa_files[]" type="file" multiple accept=".jpg,.jpeg,.png,.heic,.heif,image/*">
                            <span class="hilfe">Am Handy: Screenshot machen, dann hier auswählen. Mehrere Bilder auf einmal gehen auch.</span>
                        </div>
                        <div class="feld">
                            <label for="wa_partner">Mit wem</label>
                            <input id="wa_partner" name="wa_partner" type="text" value="{{ old('wa_partner', $charge->contact?->name) }}">
                        </div>
                        <div class="feld">
                            <label for="wa_at">Datum und Uhrzeit der Nachricht</label>
                            <input id="wa_at" name="wa_at" type="datetime-local" value="{{ old('wa_at', now()->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>

                    <div data-show-when="type=phone" class="formular" style="gap:12px">
                        <div class="feld">
                            <label for="phone_partner">Gesprächspartner</label>
                            <input id="phone_partner" name="phone_partner" type="text" value="{{ old('phone_partner', $charge->contact?->name) }}">
                        </div>
                        <div class="feld">
                            <label for="phone_topic">Thema</label>
                            <input id="phone_topic" name="phone_topic" type="text" value="{{ old('phone_topic') }}">
                        </div>
                        <div class="feld">
                            <label for="phone_at">Datum und Uhrzeit</label>
                            <input id="phone_at" name="phone_at" type="datetime-local" value="{{ old('phone_at', now()->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>

                    {{-- Nur die Datei (Mike, 10.12.2026): Betreff, Absender, Datum und Text liest die App selbst aus --}}
                    <div data-show-when="type=email" class="feld">
                        <label for="mail_file">E-Mail-Datei (.eml oder .msg)</label>
                        <input id="mail_file" name="mail_file" type="file" accept=".eml,.msg">
                        <span class="hilfe">Betreff, Absender, Datum und Text werden automatisch aus der Mail übernommen. Am PC: Mail aus Outlook in den Explorer ziehen, dann hier auswählen.</span>
                    </div>

                    <div data-show-when="type=note|phone|whatsapp" class="feld">
                        <label for="ev_body">Inhalt</label>
                        <textarea id="ev_body" name="body" rows="4" placeholder="Telefonnotiz, Vermerk, Text der E-Mail oder kurz, worum es in der WhatsApp ging …">{{ old('body') }}</textarea>
                    </div>
                    {{-- Fotos an Notiz und Telefonnotiz (Mike, 27.11.2026): erscheinen im Verlauf und im Bereich "Fotos" --}}
                    <div data-show-when="type=note|phone" class="feld">
                        <label for="ev_photos">Fotos (optional)</label>
                        <input id="ev_photos" name="ev_photos[]" type="file" multiple accept=".jpg,.jpeg,.png,.heic,.heif,image/*">
                        <span class="hilfe">Ein oder mehrere Fotos, am Handy auch direkt mit der Kamera.</span>
                    </div>
                    <div><button type="submit" class="knopf knopf-primaer">Eintrag speichern</button></div>
                </form>
                </details>
            @endcan

            <ol class="verlauf" style="margin-top:16px">
                @forelse ($charge->events as $event)
                    <li>
                        <div class="kopfzeile">
                            <span class="art art-{{ $event->type }}">{{ $event->typeLabel() }}</span>
                            <span>{{ $event->occurred_at->format('d.m.Y · H:i') }}{{ $event->user ? ' · '.$event->user->name : '' }}</span>
                            @can('verwalten')
                                @if ($event->isDeletable())
                                    <form method="POST" action="{{ route('verlauf.destroy', [$charge, $event]) }}" class="verlauf-loeschen"
                                          data-frage="{{ $event->typeLabel() }} vom {{ $event->occurred_at->format('d.m.Y H:i') }} wirklich löschen? Im Verlauf bleibt ein kurzer Vermerk, der Text steht weiter im Änderungsprotokoll."
                                          onsubmit="return confirm(this.dataset.frage)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="knopf-text" title="Eintrag löschen" aria-label="{{ $event->typeLabel() }} löschen">Löschen</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                        @if ($event->type === 'status' && isset($event->data['to']))
                            <div class="verlauf-text">
                                @if ($event->title) <strong>{{ $event->title }}:</strong> @endif
                                {{ ChargeStatus::tryFrom($event->data['from'] ?? '')?->label() ?? '–' }} → <strong>{{ ChargeStatus::from($event->data['to'])->label() }}</strong>
                                @if (! empty($event->data['reason'])) <div class="klein-grau">Grund: {{ $event->data['reason'] }}</div> @endif
                            </div>
                        @elseif ($event->type === 'email')
                            <div style="font-weight:600; margin-top:4px">{{ $event->title }}</div>
                            @if (! empty($event->data['from'])) <div class="klein-grau">Von {{ $event->data['from'] }}</div> @endif
                            @if (! empty($event->data['unreadable']))
                                <div class="klein-grau">Inhalt konnte nicht ausgelesen werden – Datei öffnen.</div>
                            @endif
                            @if ($event->body)
                                @if (mb_strlen($event->body) > 220)
                                    <details>
                                        <summary class="verlauf-text" style="cursor:pointer">{{ \Illuminate\Support\Str::limit($event->body, 200) }} <span class="klein-grau">(ganzen Text anzeigen)</span></summary>
                                        <div class="verlauf-text" style="white-space:pre-line">{{ $event->body }}</div>
                                    </details>
                                @else
                                    <div class="verlauf-text" style="white-space:pre-line">{{ $event->body }}</div>
                                @endif
                            @endif
                            @if (! empty($event->data['document_id']) && ($mailDoc = $charge->documents->firstWhere('id', $event->data['document_id'])))
                                <a href="{{ route('dokumente.show', $mailDoc) }}" class="klein-grau">📎 {{ $mailDoc->original_name }}</a>
                            @endif
                        @elseif ($event->type === 'phone')
                            <div style="margin-top:4px">
                                <strong>{{ $event->data['partner'] ?? '' }}</strong>{{ $event->title ? ' – '.$event->title : '' }}
                            </div>
                            @if ($event->body) <div class="verlauf-text" style="white-space:pre-line">{{ $event->body }}</div> @endif
                            @include('chargen._bilder', ['ids' => $event->data['document_ids'] ?? [], 'alt' => 'Foto zur Telefonnotiz'])
                        @elseif ($event->type === 'whatsapp')
                            @if (! empty($event->data['partner'])) <div style="margin-top:4px"><strong>{{ $event->data['partner'] }}</strong></div> @endif
                            @if ($event->body) <div class="verlauf-text" style="white-space:pre-line">{{ $event->body }}</div> @endif
                            @include('chargen._bilder', ['ids' => $event->data['document_ids'] ?? [], 'alt' => 'WhatsApp-Screenshot'])
                        @else
                            @if ($event->title && $event->type !== 'note') <div style="font-weight:600; margin-top:4px">{{ $event->title }}</div> @endif
                            @if ($event->body) <div class="verlauf-text" style="white-space:pre-line">{{ $event->body }}</div> @endif
                            @if ($event->type === 'note')
                                @include('chargen._bilder', ['ids' => $event->data['document_ids'] ?? [], 'alt' => 'Foto zur Notiz'])
                            @endif
                        @endif
                    </li>
                @empty
                    <li class="klein-grau">Noch keine Einträge.</li>
                @endforelse
            </ol>
            <a href="{{ route('protokoll', ['charge', $charge->id]) }}" style="display:inline-block; margin-top:8px; font-size:13px">Vollständiges Änderungsprotokoll anzeigen</a>
        </aside>
    </div>
@endsection
