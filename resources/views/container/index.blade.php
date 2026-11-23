@extends('layouts.app')

@section('titel', 'Container')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <nav class="pfad" aria-label="Pfad"><a href="{{ route('verwaltung') }}">Verwaltung</a><span>›</span><span>Container</span></nav>
            <h1>Container</h1>
            <p class="untertitel">Abrollcontainer mit Nummer und Größe. Belegung, Standort und Fahrer-Ansicht folgen später.</p>
        </div>
        @can('verwalten')
            <a href="{{ route('container.create') }}" class="knopf knopf-primaer">+ Neuer Container</a>
        @endcan
    </div>

    <section class="karte karte-liste">
        <table class="tabelle">
            <thead>
                <tr>
                    <th style="padding-left:20px">Nummer</th>
                    <th>Größe</th>
                    <th>Notiz</th>
                    <th>Status</th>
                    <th><span class="sr-only">Aktion</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($containers as $container)
                    <tr @class(['inaktiv' => ! $container->is_active])>
                        <td style="padding-left:20px"><strong>{{ $container->number }}</strong></td>
                        <td>{{ $container->size_m3 ? $container->size_m3.' m³' : '–' }}</td>
                        <td>{{ $container->notes ?: '–' }}</td>
                        <td>{!! $container->is_active ? '<span class="pill pill-gruen">aktiv</span>' : '<span class="pill">ausgemustert</span>' !!}</td>
                        <td style="text-align:right; padding-right:20px">
                            <a href="{{ route('protokoll', ['container', $container->id]) }}" class="knopf knopf-klein">Protokoll</a>
                            @can('verwalten')
                                <a href="{{ route('container.edit', $container) }}" class="knopf knopf-klein">Bearbeiten</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="leer">Noch keine Container angelegt.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
