{{-- Gemeinsames Formular für "Neues Sammelhaufwerk" und "Bearbeiten" --}}
<x-fehlerliste />

<div class="feld">
    <span class="label" id="kind_label">Art</span>
    <div class="auswahl-knoepfe auswahl-untereinander" role="radiogroup" aria-labelledby="kind_label">
        @foreach (\App\Enums\HeapKind::options() as $value => $label)
            <label class="auswahl-knopf">
                <input type="radio" name="kind" value="{{ $value }}" @checked(old('kind', $heap->kind?->value) === $value)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <span class="hilfe">Kleinanlieferungen: meist private Kleinstmengen, gesammelt bis ca. 500–1.000 t. Einzelne Kleinanlieferungen werden hier nicht erfasst (laufen über die WaWi, VE an der Waage).</span>
    @error('kind') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld" data-show-when="kind=single_charge">
    <label for="charge_id">Charge der Baustelle</label>
    <select id="charge_id" name="charge_id" data-suche="Charge suchen: Nr., Material, Kunde, Baustelle …" @class(['ungueltig' => $errors->has('charge_id')])>
        <option value="">– bitte wählen –</option>
        @foreach ($charges as $charge)
            <option value="{{ $charge->id }}" @selected((string) old('charge_id', $heap->charge_id) === (string) $charge->id)>
                {{ $charge->number }} · {{ $charge->material }} — {{ $charge->siteLabel() }} — {{ $charge->customer->nameWithNumber() }}
            </option>
        @endforeach
    </select>
    <span class="hilfe">Die Charge bekommt automatisch den Lagerort „Sammelhaufwerk“ und braucht dann keine eigene Analytik.</span>
    @error('charge_id') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld">
    <label for="number">Nummer</label>
    <div class="nummer-feld">
        <span class="nummer-vorsatz" aria-hidden="true">{{ \App\Models\CollectionHeap::PREFIX }}</span>
        <input id="number" name="number" type="text" maxlength="20" autocomplete="off"
               value="{{ old('number', $heap->number) }}"
               placeholder="{{ $heap->exists ? '' : \App\Models\CollectionHeap::nextNumber() }}"
               aria-describedby="number_hilfe" @class(['ungueltig' => $errors->has('number')])>
    </div>
    <span class="hilfe" id="number_hilfe">
        @if ($heap->exists)
            Frei änderbar. <span class="ohne-umbruch">„S-HW-“</span> steht automatisch davor.
        @else
            Leer lassen = automatisch (<span class="ohne-umbruch">{{ \App\Models\CollectionHeap::PREFIX }}{{ \App\Models\CollectionHeap::nextNumber() }}</span>). Oder eigene Nummer eintippen, z. B. „Linden-Ost-3“. <span class="ohne-umbruch">„S-HW-“</span> steht automatisch davor.
        @endif
    </span>
    @error('number') <span class="fehler">{{ $message }}</span> @enderror
</div>

<div class="feld-reihe">
    <x-feld name="area" label="Lagerfläche" :value="$heap->area" hilfe="z. B. „Fläche Nord“" />
    <x-feld name="started_on" label="Startdatum" type="date" :value="$heap->started_on?->format('Y-m-d')" />
</div>

<x-standort id="heap_geo" :lat="$heap->latitude" :lng="$heap->longitude" label="Standort des Haufwerks (Google Maps oder GPS)" />

<div class="feld-reihe">
    <x-feld name="quantity" label="Menge in t" inputmode="decimal" :value="$heap->quantity !== null ? rtrim(rtrim(str_replace('.', ',', (string) $heap->quantity), '0'), ',') : ''"
            hilfe="Von Hand, Stand laut WaWi." />
    <x-feld name="quantity_as_of" label="Menge Stand vom" type="date" :value="$heap->quantity_as_of?->format('Y-m-d')" />
</div>

<div class="feld-reihe">
    <x-feld name="sampling_by" label="Probenahme: Gutachter / Labor" :value="$heap->sampling_by" />
    <x-feld name="sampling_date" label="Probenahme: Datum" type="date" :value="$heap->sampling_date?->format('Y-m-d')" />
</div>

<x-feld name="notes" label="Notizen" type="textarea" :value="$heap->notes" />

<div class="formular-knoepfe">
    <button type="submit" class="knopf knopf-primaer">{{ $heap->exists ? 'Speichern' : 'Haufwerk anlegen' }}</button>
    <a href="{{ $heap->exists ? route('sammelhaufwerke.show', $heap) : route('sammelhaufwerke.index') }}" class="knopf">Abbrechen</a>
</div>
