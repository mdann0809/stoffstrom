{{--
    Standort eingeben (Mike, 10.12.2026): Google-Maps-Link einfügen oder am Handy per GPS übernehmen.
    Beispiel: <x-standort id="heap_geo" :lat="$heap->latitude" :lng="$heap->longitude" />
    Der Server liest den Standort mit App\Support\GeoPoint::fromRequest().
--}}
@props(['name' => 'geo', 'lat' => null, 'lng' => null, 'label' => 'Standort (Google Maps oder GPS)', 'aktiv' => true])
{{-- aktiv=false: mehrere Formulare auf einer Seite, dieses wurde nicht abgeschickt -> keine alte Eingabe, kein Fehler --}}

@php($id = $attributes->get('id', $name))
@php($current = $lat !== null && $lng !== null ? (float) $lat.', '.(float) $lng : '')
<div class="feld" data-geo>
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="text" value="{{ $aktiv ? old($name, $current) : $current }}" data-geo-input
           placeholder="Google-Maps-Link einfügen oder GPS-Knopf" autocomplete="off" @class(['ungueltig' => $aktiv && $errors->has($name)])>
    <span class="hilfe" data-geo-info>
        In Google Maps den Ort antippen → „Teilen“ → „Link kopieren“ und hier einfügen. Am Handy vor Ort geht auch der GPS-Knopf.
        @if ($current !== '')
            · <a href="{{ \App\Support\GeoPoint::mapUrl($lat, $lng) }}" target="_blank" rel="noopener">gespeicherten Standort auf Karte zeigen</a>
        @endif
    </span>
    <div>
        <button type="button" class="knopf knopf-klein" data-geo-button>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
            Aktuellen GPS-Standort übernehmen
        </button>
    </div>
    @if ($aktiv) @error($name) <span class="fehler">{{ $message }}</span> @enderror @endif
</div>
