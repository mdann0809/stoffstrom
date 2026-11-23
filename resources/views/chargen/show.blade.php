@extends('layouts.app')

@use('App\Enums\ChargeStatus')
@use('App\Enums\DocumentCategory')
@use('App\Enums\LocationType')
@php
    $customer = $charge->customer();
    $site = $charge->constructionSite;
    $target = $charge->disposalSite;
    $currentStep = $charge->status->step();
    // Checkliste der Unterlagen: [Kategorie, Pflicht-Hinweis oder null]
    $needed = [
        [DocumentCategory::Analysis, $target?->requires_analysis ? 'Pflicht für '.$target->name : null],
        [DocumentCategory::Characterization, null],
        [DocumentCategory::Ve, $target?->requires_ve ? 'Pflicht für '.$target->name : null],
        [DocumentCategory::Order, null],
        [DocumentCategory::Offer, null],
    ];
@endphp

@section('titel', $charge->number)

@section('inhalt')
    {{-- ---------- Pfad und Kopf ---------- --}}
    <nav class="pfad" aria-label="Pfad">
        <a href="{{ route('start') }}">Chargen</a><span>›</span>
        <a href="{{ route('kunden.show', $customer) }}">{{ $customer->displayNumber() }} {{ $customer->name }}</a><span>›</span>
        <a href="{{ route('baustellen.show', $site) }}">{{ $site->displayNumber() }} {{ $site->name }}</a><span>›</span>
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
                <strong class="nummer">{{ $customer->displayNumber() }}</strong> {{ $customer->name }} ·
                <strong class="nummer">{{ $site->displayNumber() }}</strong> {{ $site->name }}
            </p>
        </div>
        @can('verwalten')
            <div class="formular-knoepfe">
                <a href="{{ route('chargen.edit', $charge) }}" class="knopf">Bearbeiten</a>
                <a href="#status-aendern" class="knopf knopf-primaer">Status ändern</a>
            </div>
        @endcan
    </div>

    {{-- ---------- Statusleiste ---------- --}}
    <ol class="statusleiste" aria-label="Statusverlauf">
        @foreach (ChargeStatus::flow() as $step)
            @if ($charge->status === ChargeStatus::NotOrdered)
                <li>{{ $step->label() }}</li>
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
                    <a href="#dokumente" class="knopf" style="background:#8a1c1c; border-color:#8a1c1c; color:#fff">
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
                    {{ $target->name }} nimmt nur bis <strong>{{ $target->maxClassification->name }}</strong> an.
                </div>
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

    <div class="zweispaltig">
        <div class="haupt">
            {{-- ---------- Stammdaten ---------- --}}
            <section class="karte">
                <h2>Stammdaten</h2>
                <dl class="daten">
                    <div><dt>Kunde</dt><dd>{{ $customer->name }} <span class="nummer">{{ $customer->displayNumber() }}</span></dd></div>
                    <div><dt>Ansprechpartner</dt><dd>{{ $charge->contact ? $charge->contact->label().($charge->contact->phone ? ' · '.$charge->contact->phone : '') : '–' }}</dd></div>
                    <div><dt>Baustelle</dt><dd>{{ $site->name }} <span class="nummer">{{ $site->displayNumber() }}</span></dd></div>
                    <div><dt>Menge geplant</dt><dd>{{ $charge->quantityLabel() }}</dd></div>
                    <div>
                        <dt>Abfallschlüssel (AVV)</dt>
                        <dd>{{ $charge->wasteCode ? $charge->wasteCode->displayCode().' – '.$charge->wasteCode->description : '– noch offen –' }}</dd>
                    </div>
                    <div><dt>Einstufung</dt><dd>{{ $charge->classification?->name ?? '– noch offen –' }}</dd></div>
                    <div>
                        <dt>Probenahme</dt>
                        <dd>{{ collect([$charge->sampling_by, $charge->sampling_date?->format('d.m.Y')])->filter()->join(' · ') ?: '–' }}</dd>
                    </div>
                    <div>
                        <dt>Gefährlicher Abfall</dt>
                        <dd>
                            @if ($charge->isHazardous())
                                <span class="pill pill-rot">Ja</span>
                                Nachweis-Nr.: {{ $charge->disposal_proof_number ?: 'fehlt' }}
                            @else
                                Nein
                            @endif
                        </dd>
                    </div>
                    <div><dt>Termin</dt><dd>{{ $charge->scheduleLabel() }}</dd></div>
                    <div>
                        <dt>Wiedervorlage</dt>
                        <dd>
                            {{ $charge->follow_up_date?->format('d.m.Y') ?? '–' }}
                            @if ($charge->isFollowUpDue()) <span class="hinweis hinweis-info">fällig</span> @endif
                        </dd>
                    </div>
                </dl>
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
                            @if (! $target->maxClassification)
                                <span class="klein-grau">Keine Einstufungsgrenze hinterlegt.</span>
                            @elseif (! $charge->classification)
                                <span class="klein-grau">Annahme bis {{ $target->maxClassification->name }} – Einstufung der Charge noch offen.</span>
                            @elseif ($classificationTooHigh)
                                <span class="check-warn">✗ Einstufung {{ $charge->classification->name }} liegt über {{ $target->maxClassification->name }}</span>
                            @else
                                <span class="check-ok">✓ Einstufung {{ $charge->classification->name }} passt (Annahme bis {{ $target->maxClassification->name }})</span>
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
                                    <span>{{ $location->label() }}</span>
                                    @can('verwalten')
                                        <form method="POST" action="{{ route('chargen.lagerorte.destroy', [$charge, $location]) }}">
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
                        <details class="aufklapp" @if ($errors->has('type') || $errors->has('container_id')) open @endif>
                            <summary class="knopf knopf-klein">+ Lagerort hinzufügen</summary>
                            <form method="POST" action="{{ route('chargen.lagerorte.store', $charge) }}" class="formular aufklapp-inhalt">
                                @csrf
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
                                            <option value="{{ $container->id }}">{{ $container->label() }}</option>
                                        @endforeach
                                    </select>
                                    @if ($containers->isEmpty())
                                        <span class="hilfe">Noch keine Container angelegt: <a href="{{ route('container.create') }}">Container anlegen</a></span>
                                    @endif
                                    @error('container_id') <span class="fehler">{{ $message }}</span> @enderror
                                </div>
                                <x-feld name="description" id="loc_description" label="Beschreibung (optional)" hilfe="z. B. „Kirchfeld, Ostseite“ oder „Halle 2“" />
                                <div><button type="submit" class="knopf knopf-primaer">Hinzufügen</button></div>
                            </form>
                        </details>
                    @endcan
                </section>
            </div>

            {{-- ---------- Dokumente (Checkliste; Hochladen folgt in Schritt 4) ---------- --}}
            <section class="karte" id="dokumente">
                <h2>Dokumente</h2>
                <ul class="unterpunkte">
                    @foreach ($needed as [$category, $requiredText])
                        @php($docs = $charge->documents->where('category', $category))
                        <li style="justify-content:flex-start">
                            @if ($docs->isNotEmpty())
                                <span style="width:22px; color:var(--ok-text); font-weight:700">✓</span>
                            @elseif ($requiredText)
                                <span style="width:22px; color:var(--fehler-text); font-weight:700">✗</span>
                            @else
                                <span style="width:22px; color:var(--text-leise)">–</span>
                            @endif
                            <span style="width:230px; color:var(--text-leise)">{{ $category->label() }}</span>
                            @if ($docs->isNotEmpty())
                                <span>{{ $docs->pluck('original_name')->join(', ') }}</span>
                            @elseif ($requiredText)
                                <span style="color:var(--fehler-text); font-weight:600">fehlt – {{ $requiredText }}</span>
                            @else
                                <span class="klein-grau">noch keins</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="klein-grau" style="margin:14px 0 0">Das Hochladen von Dokumenten (per Drag &amp; Drop) kommt im nächsten Schritt.</p>
            </section>

            {{-- ---------- Status ändern ---------- --}}
            @can('verwalten')
                <section class="karte" id="status-aendern">
                    <h2>Status ändern</h2>
                    @error('status')
                        <div class="meldung meldung-fehler" role="alert" style="margin-bottom:14px">{{ $message }}</div>
                    @enderror
                    <form method="POST" action="{{ route('chargen.status', $charge) }}" class="formular">
                        @csrf
                        <div class="feld-reihe">
                            <div class="feld">
                                <label for="status">Neuer Status</label>
                                <select id="status" name="status">
                                    @foreach (ChargeStatus::cases() as $option)
                                        <option value="{{ $option->value }}" @selected($option === $charge->status)>
                                            {{ $option->label() }}{{ $option->needsRelease() && $problems ? ' (gesperrt: Unterlagen fehlen)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="hilfe">„Freigegeben“ und alle späteren Status gehen erst, wenn oben keine roten Hinweise mehr stehen.</span>
                            </div>
                            <div class="feld" data-show-when="status=not_ordered">
                                <label for="not_ordered_reason">Grund (optional)</label>
                                <input id="not_ordered_reason" name="not_ordered_reason" type="text" placeholder="z. B. zu teuer, anderer Entsorger" maxlength="255">
                            </div>
                        </div>
                        <div><button type="submit" class="knopf knopf-primaer">Status speichern</button></div>
                    </form>
                    @if ($charge->status === ChargeStatus::NotOrdered)
                        <form method="POST" action="{{ route('chargen.reaktivieren', $charge) }}" style="margin-top:14px">
                            @csrf
                            <button type="submit" class="knopf">Reaktivieren (zurück auf den Status davor)</button>
                        </form>
                    @endif
                </section>
            @endcan
        </div>

        {{-- ---------- Verlauf ---------- --}}
        <aside class="seite karte">
            <h2>Verlauf</h2>
            <p class="klein-grau" style="margin:0 0 8px">Notizen, Telefonnotizen und E-Mails kommen im nächsten Schritt.</p>
            <ol class="verlauf">
                @forelse ($charge->events as $event)
                    <li>
                        <div class="kopfzeile">
                            <span class="art">{{ $event->title ?: $event->typeLabel() }}</span>
                            <span>{{ $event->occurred_at->format('d.m.Y · H:i') }}{{ $event->user ? ' · '.$event->user->name : '' }}</span>
                        </div>
                        <div style="margin-top:4px; color:var(--text-mittel)">
                            @if ($event->type === 'status' && isset($event->data['to']))
                                {{ ChargeStatus::tryFrom($event->data['from'] ?? '')?->label() ?? '–' }} → <strong>{{ ChargeStatus::from($event->data['to'])->label() }}</strong>
                                @if (! empty($event->data['reason'])) <div class="klein-grau">Grund: {{ $event->data['reason'] }}</div> @endif
                            @else
                                {{ $event->body }}
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="klein-grau">Noch keine Einträge.</li>
                @endforelse
            </ol>
        </aside>
    </div>
@endsection
