<x-fehlerliste />

@unless ($customer->is_internal)
    <x-feld name="number" label="Kundennummer (aus der Warenwirtschaft)" :value="$customer->number"
            hilfe="Mit oder ohne # eingeben, z. B. 100850. Angezeigt wird sie immer als #100850." autocomplete="off" />
@endunless
<x-feld name="name" label="Name" :value="$customer->name" required />
<x-feld name="street" label="Straße und Hausnummer" :value="$customer->street" />
<div class="feld-reihe">
    <x-feld name="zip" label="PLZ" :value="$customer->zip" inputmode="numeric" />
    <x-feld name="city" label="Ort" :value="$customer->city" />
</div>
<div class="feld-reihe">
    <x-feld name="phone" label="Telefon" type="tel" :value="$customer->phone" />
    <x-feld name="email" label="E-Mail" type="email" :value="$customer->email" />
</div>
<x-feld name="notes" label="Notizen" type="textarea" :value="$customer->notes" />

<div class="formular-knoepfe">
    <button type="submit" class="knopf knopf-primaer">{{ $customer->exists ? 'Speichern' : 'Kunde anlegen' }}</button>
    <a href="{{ $customer->exists ? route('kunden.show', $customer) : route('kunden.index') }}" class="knopf">Abbrechen</a>
</div>
