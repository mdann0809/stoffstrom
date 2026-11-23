{{--
    Eingabefeld mit Beschriftung, Hilfetext und Fehlermeldung.
    Beispiel: <x-feld name="name" label="Name" :value="$kunde->name" required />
--}}
@props(['name', 'label', 'value' => null, 'type' => 'text', 'hilfe' => null])

@php($id = $attributes->get('id', $name))
<div class="feld">
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="3"
            {{ $attributes->except('id')->class(['ungueltig' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
            {{ $attributes->except('id')->class(['ungueltig' => $errors->has($name)]) }}>
    @endif
    @if ($hilfe)
        <span class="hilfe">{{ $hilfe }}</span>
    @endif
    @error($name)
        <span class="fehler">{{ $message }}</span>
    @enderror
</div>
