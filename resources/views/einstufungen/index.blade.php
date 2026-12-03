@extends('layouts.app')

@section('titel', 'Einstufungen')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <nav class="pfad" aria-label="Pfad"><a href="{{ route('verwaltung') }}">Verwaltung</a><span>›</span><span>Einstufungen</span></nav>
            <h1>Einstufungen</h1>
            <p class="untertitel">Von oben (beste) nach unten. Die Reihenfolge bestimmt die Warnung „Einstufung passt nicht zum Ziel“. Boden und Straßenaufbruch werden getrennt verglichen.</p>
        </div>
        @can('verwalten')
            <a href="{{ route('einstufungen.create') }}" class="knopf knopf-primaer">+ Neue Einstufung</a>
        @endcan
    </div>

    <section class="karte karte-liste">
        <table class="tabelle">
            <thead>
                <tr>
                    <th style="padding-left:20px">Rang</th>
                    <th>Einstufung</th>
                    <th>Leiter</th>
                    <th>Status</th>
                    <th><span class="sr-only">Aktion</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($classifications as $classification)
                    <tr @class(['inaktiv' => ! $classification->is_active])>
                        <td style="padding-left:20px">{{ $classification->rank }}</td>
                        <td><strong>{{ $classification->name }}</strong>@if ($classification->note)<div class="klein-grau">{{ $classification->note }}</div>@endif @if ($classification->avv_code)<div class="klein-grau">passender AVV-Schlüssel: {{ $classification->avv_code }}</div>@endif</td>
                        <td>{{ \App\Models\Classification::SCALES[$classification->scale] }}</td>
                        <td>{!! $classification->is_active ? '<span class="pill pill-gruen">aktiv</span>' : '<span class="pill">ausgeblendet</span>' !!}</td>
                        <td style="text-align:right; padding-right:20px">
                            @can('verwalten')
                                <a href="{{ route('einstufungen.edit', $classification) }}" class="knopf knopf-klein">Bearbeiten</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
