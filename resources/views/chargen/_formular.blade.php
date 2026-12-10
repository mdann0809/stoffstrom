{{-- Gemeinsames Formular für "Neue Charge" und "Charge bearbeiten" --}}
<x-fehlerliste />

{{-- ---------- Herkunft ---------- --}}
<h2 class="abschnitt">Herkunft</h2>

<div class="feld">
    <label for="customer_id">Kunde</label>
    <select id="customer_id" name="customer_id" required data-suche="Kunde suchen: Name oder #Nummer …" @class(['ungueltig' => $errors->has('customer_id')])>
        <option value="">– bitte wählen –</option>
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $charge->customer_id) === (string) $customer->id)>{{ $customer->nameWithNumber() }}</option>
        @endforeach
    </select>
    <span class="hilfe">Kunde fehlt? <a href="{{ route('kunden.create') }}">Neuen Kunden anlegen</a>.</span>
    @error('customer_id') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld">
    <label for="construction_site_id">Baustelle (optional)</label>
    <select id="construction_site_id" name="construction_site_id" data-suche="Baustelle suchen: Baustelle, Kunde oder #Nummer …" @class(['ungueltig' => $errors->has('construction_site_id')])>
        <option value="">– ohne Baustelle (Abholung beim Kunden) –</option>
        @foreach ($sites as $site)
            <option value="{{ $site->id }}" data-customer="{{ $site->customer_id }}"
                    @selected((string) old('construction_site_id', $charge->construction_site_id) === (string) $site->id)>
                {{ $site->nameWithNumber() }} — {{ $site->customer->nameWithNumber() }}
            </option>
        @endforeach
    </select>
    <span class="hilfe">Ohne Baustelle gilt die Kundenadresse, z. B. bei Privatkunden. Wählst du zuerst die Baustelle, wird der Kunde automatisch gesetzt. Baustelle fehlt? <a href="{{ route('baustellen.create', ['zurueck' => 'charge']) }}">Neue Baustelle anlegen</a>.</span>
    @error('construction_site_id') <span class="fehler">{{ $message }}</span> @enderror
</div>

{{-- Zwei Ansprechpartner (Mike, 10.12.2026): kaufmännisch und vor Ort auf der Baustelle --}}
@foreach (['commercial_contact_id' => ['Kaufmännischer Ansprechpartner', 'Für Angebot, Auftrag und Rechnung.'],
           'contact_id' => ['Kontakt vor Ort (Baustelle)', 'Steht im Steckbrief für die Fahrer.']] as $field => [$fieldLabel, $fieldHelp])
<div class="feld">
    <label for="{{ $field }}">{{ $fieldLabel }}</label>
    <select id="{{ $field }}" name="{{ $field }}" data-ansprechpartner @class(['ungueltig' => $errors->has($field)])>
        <option value="">– keiner –</option>
        @foreach ($contacts as $contact)
            <option value="{{ $contact->id }}" data-customer="{{ $contact->customer_id }}"
                    @selected((string) old($field, $charge->{$field}) === (string) $contact->id)>
                {{ $contact->labelWithPhone() }}
            </option>
        @endforeach
    </select>
    <span class="hilfe">{{ $fieldHelp }} Es erscheinen die Ansprechpartner des Kunden, neue legst du auf der Kundenseite an.</span>
    @error($field) <span class="fehler">{{ $message }}</span> @enderror
</div>
@endforeach
</div>

{{-- ---------- Material ---------- --}}
<h2 class="abschnitt">Material</h2>

<x-feld name="material" label="Material / Bezeichnung" :value="$charge->material" required hilfe="z. B. „Bodenaushub Z1.1“ oder „Humus / Überdeckmaterial“" />

<div class="feld">
    <label for="waste_code_id">AVV-Abfallschlüssel</label>
    <select id="waste_code_id" name="waste_code_id" data-suche="AVV suchen: Nummer oder Text, z. B. 17 05 oder Boden …" @class(['ungueltig' => $errors->has('waste_code_id')])>
        <option value="">– noch offen –</option>
        {{-- Die 5 meistverwendeten oben und hervorgehoben (Mike, 25.11.2026) --}}
        @foreach (['top' => 'Häufig verwendet', 'rest' => 'Alle Schlüssel'] as $group => $groupLabel)
            @continue($wasteCodes[$group]->isEmpty())
            <optgroup label="{{ $groupLabel }}">
                @foreach ($wasteCodes[$group] as $code)
                    <option value="{{ $code->id }}" @if ($group === 'top') data-oft="{{ $code->timesUsed() }}" @endif
                            @selected((string) old('waste_code_id', $charge->waste_code_id) === (string) $code->id)>
                        {{ $code->displayCode() }} – {{ \Illuminate\Support\Str::limit($code->description, 90) }}
                    </option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    <span class="hilfe">Die {{ \App\Models\WasteCode::TOP_COUNT }} meistverwendeten stehen oben (★). Schlüssel mit * sind gefährlich – das wird automatisch übernommen.</span>
    @error('waste_code_id') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld">
    <label for="classification_id">Einstufung</label>
    <select id="classification_id" name="classification_id">
        <option value="">– noch offen –</option>
        @include('einstufungen._optionen', ['selected' => old('classification_id', $charge->classification_id)])
    </select>
</div>

<div class="feld">
    <span class="label">Menge geplant</span>
    <div class="menge-reihe">
        <label class="haken" style="min-height:44px">
            <input type="hidden" name="quantity_approx" value="0">
            <input type="checkbox" name="quantity_approx" value="1" @checked(old('quantity_approx', $charge->quantity_approx))> ca.
        </label>
        <label for="quantity" class="sr-only">Menge</label>
        <input id="quantity" name="quantity" type="text" inputmode="decimal" placeholder="z. B. 600"
               value="{{ old('quantity', $charge->quantity !== null ? rtrim(rtrim(str_replace('.', ',', (string) $charge->quantity), '0'), ',') : '') }}"
               @class(['ungueltig' => $errors->has('quantity')])>
        <label for="quantity_unit" class="sr-only">Einheit</label>
        <select id="quantity_unit" name="quantity_unit" @class(['ungueltig' => $errors->has('quantity_unit')])>
            @foreach (\App\Models\Charge::UNITS as $value => $label)
                <option value="{{ $value }}" @selected(old('quantity_unit', $charge->quantity_unit) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    @error('quantity') <span class="fehler">{{ $message }}</span> @enderror
    @error('quantity_unit') <span class="fehler">{{ $message }}</span> @enderror
</div>

{{-- ---------- Probenahme und Deklaration ---------- --}}
<h2 class="abschnitt">Probenahme und Deklaration</h2>

@unless ($charge->exists)
    <div class="feld">
        <span class="label" id="start_status_label">Stand beim Anlegen</span>
        <div class="auswahl-knoepfe auswahl-untereinander" role="radiogroup" aria-labelledby="start_status_label">
            @foreach (\App\Enums\ChargeStatus::startOptions() as $value => $label)
                <label class="auswahl-knopf">
                    <input type="radio" name="start_status" value="{{ $value }}" @checked(old('start_status', 'arising') === $value)>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <span class="hilfe">Schickt der Kunde die Deklaration mit den Analysen schon mit der Anfrage, wähle die zweite Möglichkeit und lade die Unterlagen danach gleich hoch.</span>
    </div>
@endunless

<div class="feld">
    <label class="haken">
        <input type="hidden" name="greenfield" value="0">
        <input type="checkbox" name="greenfield" value="1" @checked(old('greenfield', $charge->greenfield))>
        Boden Z0 aus eindeutiger Herkunft ohne Verdacht („grüne Wiese“) – Probenahme und Deklaration entfallen
    </label>
    <span class="hilfe">Nur zusammen mit der Einstufung Z0. Verlangt das Ziel eine Analytik (z. B. Grube Linden), bleibt sie trotzdem Pflicht.</span>
    @error('greenfield') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld-reihe">
    <x-feld name="sampling_by" label="Probenahme: Gutachter / Labor" :value="$charge->sampling_by" />
    <x-feld name="sampling_date" label="Probenahme: Datum" type="date" :value="$charge->sampling_date?->format('Y-m-d')" />
</div>

{{-- ---------- Ziel ---------- --}}
<h2 class="abschnitt">Ziel</h2>

<div class="feld">
    <label for="disposal_site_id">Entsorgungsstelle</label>
    <select id="disposal_site_id" name="disposal_site_id" @class(['ungueltig' => $errors->has('disposal_site_id')])>
        <option value="">– noch offen –</option>
        @foreach ($disposalSites as $site)
            <option value="{{ $site->id }}" @selected((string) old('disposal_site_id', $charge->disposal_site_id) === (string) $site->id)>
                {{ $site->name }}{{ $site->is_own ? ' (eigene)' : '' }}{{ $site->maxClassification ? ' · bis '.$site->maxClassification->name : '' }} · {{ $site->unitsLabel() }}{{ $site->requires_ve ? ' · VE' : '' }}{{ $site->requires_analysis ? ' · Analytik' : '' }}
            </option>
        @endforeach
    </select>
    <span class="hilfe">Bei Z0 und Z1.1 sind wir selbst der Entsorger – dann nur eine eigene Grube bzw. ein eigenes Lager wählen. Humus zum Wiederverkauf: „Humuslager Kieswerk“ (keine VE). Ziel fehlt? <a href="{{ route('entsorgungsstellen.create') }}">Neue Entsorgungsstelle anlegen</a></span>
    @error('disposal_site_id') <span class="fehler">{{ $message }}</span> @enderror
</div>

<x-feld name="disposal_proof_number" label="Entsorgungsnachweis-Nr." :value="$charge->disposal_proof_number"
        hilfe="Pflicht bei gefährlichem Abfall (AVV-Schlüssel mit *), sonst leer lassen." />

{{-- ---------- Transport und Termine ---------- --}}
<h2 class="abschnitt">Transport und Termine</h2>

<div class="feld">
    <span class="label" id="execution_type_label">Ausführung (steht auf dem Steckbrief für den Fahrer)</span>
    <div class="auswahl-knoepfe" role="radiogroup" aria-labelledby="execution_type_label">
        <label class="auswahl-knopf">
            <input type="radio" name="execution_type" value="" @checked(old('execution_type', $charge->execution_type?->value) === null || old('execution_type', $charge->execution_type?->value) === '')>
            <span>noch offen</span>
        </label>
        @foreach (\App\Enums\ExecutionType::options() as $value => $label)
            <label class="auswahl-knopf">
                <input type="radio" name="execution_type" value="{{ $value }}" @checked(old('execution_type', $charge->execution_type?->value) === $value)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    @error('execution_type') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld-reihe">
    <div>
        <x-feld name="scheduled_date" label="Termin der Abfuhr" type="date" :value="$charge->scheduled_date?->format('Y-m-d')" />
        <x-haken name="scheduled_is_week" label="Nur die Kalenderwoche zählt (Anzeige als „KW …“)" :checked="$charge->scheduled_is_week" />
    </div>
    <x-feld name="follow_up_date" label="Wiedervorlage (optional)" type="date" :value="$charge->follow_up_date?->format('Y-m-d')"
            hilfe="Leer lassen, wenn keine Erinnerung nötig ist." />
</div>

<x-feld name="driver_notes" label="Hinweise für Fahrer" type="textarea" :value="$charge->driver_notes"
        hilfe="Erscheint groß auf dem Steckbrief-Bild, z. B. Zufahrt. Bitte kurz halten (etwa 3–4 Sätze). Keine Preise." />

<div class="formular-knoepfe">
    <button type="submit" class="knopf knopf-primaer">{{ $charge->exists ? 'Speichern' : 'Charge anlegen' }}</button>
    <a href="{{ $charge->exists ? route('chargen.show', $charge) : route('start') }}" class="knopf">Abbrechen</a>
</div>
