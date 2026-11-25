@extends('layouts.app')

@section('titel', 'Benutzer')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Benutzer</h1>
            <p class="untertitel">Wer darf welche Bereiche nutzen und mit welchen Rechten</p>
        </div>
        <a href="{{ route('benutzer.create') }}" class="knopf knopf-primaer">+ Neuer Benutzer</a>
    </div>

    <section class="karte" style="padding:0; overflow:hidden">
        <div class="tabelle-rahmen">
            <table class="tabelle">
                <thead>
                    <tr>
                        <th style="padding-left:24px">Name</th>
                        <th>Benutzername</th>
                        <th>Rolle</th>
                        <th>Bereiche</th>
                        <th>Status</th>
                        <th><span class="sr-only">Aktion</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr @class(['inaktiv' => ! $user->is_active])>
                            <td style="padding-left:24px"><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->username }}</td>
                            <td>
                                <span @class(['pill', 'pill-blau' => $user->role === \App\Enums\Role::Full])>{{ $user->role->label() }}</span>
                            </td>
                            <td>{{ $user->areaLabels() }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="pill pill-gruen">aktiv</span>
                                @else
                                    <span class="pill pill-rot">deaktiviert</span>
                                @endif
                            </td>
                            <td style="text-align:right; padding-right:24px">
                                <a href="{{ route('benutzer.edit', $user) }}" class="knopf knopf-klein">Bearbeiten</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
