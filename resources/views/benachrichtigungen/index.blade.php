@extends('layouts.app')

@section('titel', 'Benachrichtigungen')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <h1>Benachrichtigungen</h1>
            <p class="untertitel">Hinweise der App an alle mit Vollzugriff oder als Mitarbeiter: automatisch entsorgte Chargen, Container ohne Charge, fällige Wiedervorlagen.</p>
        </div>
        @if ($notifications->whereNull('read_at')->isNotEmpty())
            <form method="POST" action="{{ route('benachrichtigungen.gelesen') }}">
                @csrf
                <button type="submit" class="knopf">Alle als gelesen markieren</button>
            </form>
        @endif
    </div>

    <section class="karte">
        @if ($notifications->isEmpty())
            <p class="leer" style="margin:0">Keine Benachrichtigungen.</p>
        @else
            <ul class="unterpunkte benachrichtigungen">
                @foreach ($notifications as $notification)
                    <li @class(['ungelesen' => $notification->read_at === null, 'warn' => ($notification->data['kind'] ?? '') === 'warn'])>
                        <a href="{{ route('benachrichtigungen.open', $notification->id) }}">
                            <strong>{{ $notification->data['title'] ?? 'Hinweis' }}</strong>
                            @if (! empty($notification->data['text'])) <span class="klein-mittel">{{ $notification->data['text'] }}</span> @endif
                            <span class="klein-grau">{{ $notification->created_at->format('d.m.Y H:i') }}{{ $notification->read_at === null ? ' · neu' : '' }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
