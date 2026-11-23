<x-fehlerliste />
@if (request('zurueck') || old('zurueck'))
    <input type="hidden" name="zurueck" value="{{ old('zurueck', request('zurueck')) }}">
@endif

<div class="feld">
    <label for="customer_id">Kunde</label>
    <select id="customer_id" name="customer_id" required @class(['ungueltig' => $errors->has('customer_id')])>
        <option value="">– bitte wählen –</option>
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $site->customer_id) === (string) $customer->id)>
                {{ $customer->displayNumber() ? $customer->displayNumber().' ' : '' }}{{ $customer->name }}
            </option>
        @endforeach
    </select>
    <span class="hilfe">Kunde fehlt? <a href="{{ route('kunden.create') }}">Neuen Kunden anlegen</a></span>
    @error('customer_id') <span class="fehler">{{ $message }}</span> @enderror
</div>

<x-feld name="number" label="Baustellennummer (aus der Warenwirtschaft)" :value="$site->number"
        hilfe="Mit oder ohne # eingeben, z. B. 15957. Angezeigt wird sie immer als #15957." autocomplete="off" />
<x-feld name="name" label="Bezeichnung" :value="$site->name" required hilfe="z. B. „Baugebiet Kirchfeld, Vilshofen“" />
<x-feld name="street" label="Straße und Hausnummer" :value="$site->street" />
<div class="feld-reihe">
    <x-feld name="zip" label="PLZ" :value="$site->zip" inputmode="numeric" />
    <x-feld name="city" label="Ort" :value="$site->city" />
</div>
<x-feld name="notes" label="Notizen" type="textarea" :value="$site->notes" hilfe="z. B. Zufahrt, Besonderheiten" />

<div class="formular-knoepfe">
    <button type="submit" class="knopf knopf-primaer">{{ $site->exists ? 'Speichern' : 'Baustelle anlegen' }}</button>
    <a href="{{ $site->exists ? route('baustellen.show', $site) : route('baustellen.index') }}" class="knopf">Abbrechen</a>
</div>
