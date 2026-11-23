{{-- Ankreuzfeld. Beispiel: <x-haken name="requires_ve" label="VE erforderlich" :checked="$stelle->requires_ve" /> --}}
@props(['name', 'label', 'checked' => false])

<label class="haken">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))>
    {{ $label }}
</label>
@error($name)
    <span class="fehler" style="color:var(--fehler-text);font-size:13px;font-weight:600">{{ $message }}</span>
@enderror
