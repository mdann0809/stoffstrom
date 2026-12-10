@extends('layouts.app')

@section('titel', 'Entsorgungsstellen')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Entsorgungsstellen</h1>
            <p class="untertitel">Gruben, Deponien und Anlagen mit ihren Annahme-Regeln</p>
        </div>
        @can('verwalten')
            <a href="{{ route('entsorgungsstellen.create') }}" class="knopf knopf-primaer">+ Neue Entsorgungsstelle</a>
        @endcan
    </div>

    @include('entsorgungsstellen._reiter')

    <section class="karte karte-liste">
        <div class="tabelle-rahmen">
            <table class="tabelle">
                <thead>
                    <tr>
                        <th style="padding-left:20px">Entsorgungsstelle</th>
                        <th>Betreiber</th>
                        <th>Annahme bis</th>
                        <th>VE nötig</th>
                        <th>Analytik nötig</th>
                        <th>Einheiten</th>
                        <th><span class="sr-only">Aktion</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sites as $site)
                        <tr>
                            <td style="padding-left:20px">
                                <strong>{{ $site->name }}</strong>
                                @if ($site->is_own) <span class="pill pill-blau">eigene</span> @endif
                                <div class="klein-grau">{{ $site->type }}{{ $site->type && $site->addressLine() ? ' · ' : '' }}{{ $site->addressLine() }}</div>
                                @unless ($site->addressLine())
                                    <div class="klein-grau" style="color:#7a4a00">Adresse fehlt noch</div>
                                @endunless
                                @if ($site->phone)
                                    <div class="klein-grau">Annahme: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site->phone) }}">{{ $site->phone }}</a></div>
                                @endif
                            </td>
                            <td>{{ $site->operator?->name ?? '–' }}</td>
                            <td><strong>{{ $site->maxClassification?->name ?? '–' }}</strong>@if ($site->maxAsphaltClassification)<div class="klein-grau">{{ $site->maxAsphaltClassification->name }}</div>@endif</td>
                            <td>{!! $site->requires_ve ? '<span class="pill pill-blau">ja</span>' : 'nein' !!}</td>
                            <td>
                                {!! $site->requires_analysis ? '<span class="pill pill-blau">ja</span>' : 'nein' !!}
                            </td>
                            <td>{{ $site->unitsLabel() }}</td>
                            <td style="text-align:right; padding-right:20px">
                                @can('verwalten')
                                    <a href="{{ route('entsorgungsstellen.edit', $site) }}" class="knopf knopf-klein">Bearbeiten</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="leer">Noch keine Entsorgungsstellen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <p class="klein-grau" style="margin:0">Bei „Analytik nötig“ gilt eine Ausnahme: Ist die Charge einem Sammelhaufwerk zugeordnet, reicht dessen Analytik.</p>
@endsection
