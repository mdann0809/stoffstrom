@extends('layouts.app')

@section('titel', 'Betreiber')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Betreiber</h1>
            <p class="untertitel">Firmen und Körperschaften, die Entsorgungsstellen betreiben</p>
        </div>
        @can('verwalten')
            <a href="{{ route('betreiber.create') }}" class="knopf knopf-primaer">+ Neuer Betreiber</a>
        @endcan
    </div>

    @include('entsorgungsstellen._reiter')

    <section class="karte karte-liste">
        <div class="tabelle-rahmen">
            <table class="tabelle">
                <thead>
                    <tr>
                        <th style="padding-left:20px">Betreiber</th>
                        <th>Adresse</th>
                        <th>Ansprechpartner</th>
                        <th>Entsorgungsstellen</th>
                        <th><span class="sr-only">Aktion</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($operators as $operator)
                        <tr>
                            <td style="padding-left:20px"><strong>{{ $operator->name }}</strong></td>
                            <td>{{ $operator->addressLine() ?: '–' }}</td>
                            <td>
                                {{ $operator->contact_name ?: '–' }}
                                <div class="klein-grau">{{ collect([$operator->phone, $operator->email])->filter()->join(' · ') }}</div>
                            </td>
                            <td>{{ $operator->disposal_sites_count }}</td>
                            <td style="text-align:right; padding-right:20px">
                                @can('verwalten')
                                    <div class="formular-knoepfe" style="justify-content:flex-end">
                                        <a href="{{ route('betreiber.edit', $operator) }}" class="knopf knopf-klein">Bearbeiten</a>
                                        @if ($operator->disposal_sites_count === 0)
                                            <form method="POST" action="{{ route('betreiber.destroy', $operator) }}"
                                                  data-frage="Betreiber „{{ $operator->name }}“ in den Papierkorb legen?" onsubmit="return confirm(this.dataset.frage)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="knopf knopf-klein knopf-gefahr">Löschen</button>
                                            </form>
                                        @else
                                            <span class="klein-grau" title="Erst die Entsorgungsstellen einem anderen Betreiber zuordnen">nicht löschbar</span>
                                        @endif
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="leer">Noch keine Betreiber.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
