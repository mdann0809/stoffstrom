@extends('layouts.app')

@section('titel', $container->exists ? 'Container bearbeiten' : 'Neuer Container')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad"><a href="{{ route('container.index') }}">Container</a><span>›</span><span>{{ $container->exists ? $container->number : 'Neu' }}</span></nav>
        <h1>{{ $container->exists ? 'Container '.$container->number : 'Neuer Container' }}</h1>
    </div>

    <section class="karte">
        <form method="POST" class="formular"
              action="{{ $container->exists ? route('container.update', $container) : route('container.store') }}">
            @csrf
            @if ($container->exists) @method('PUT') @endif
            <x-fehlerliste />
            <div class="feld-reihe">
                <x-feld name="number" label="Nummer" :value="$container->number" required hilfe="z. B. 07 – muss eindeutig sein" />
                <x-feld name="size_m3" label="Größe in m³" type="number" :value="$container->size_m3" min="1" max="100" />
            </div>
            <x-feld name="notes" label="Notiz" type="textarea" :value="$container->notes" />
            <x-haken name="is_active" label="Aktiv (im Einsatz)" :checked="$container->is_active" />
            <div class="formular-knoepfe">
                <button type="submit" class="knopf knopf-primaer">Speichern</button>
                <a href="{{ route('container.index') }}" class="knopf">Abbrechen</a>
            </div>
        </form>
    </section>
@endsection
