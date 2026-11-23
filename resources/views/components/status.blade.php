{{-- Farbiges Status-Etikett. Beispiel: <x-status :status="$charge->status" /> --}}
@props(['status'])
@php([$bg, $fg] = $status->colors())
<span class="pill" style="background: {{ $bg }}; color: {{ $fg }}">{{ $status->label() }}</span>
