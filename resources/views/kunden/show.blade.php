@extends('layouts.app')

@section('titel', $customer->name)

@section('inhalt')
    <div class="seitenkopf">
        <div>
            <nav class="pfad" aria-label="Pfad"><a href="{{ route('kunden.index') }}">Kunden</a><span>›</span><span>{{ $customer->name }}</span></nav>
            <h1>{{ $customer->name }}</h1>
            <p class="untertitel"><span class="nummer">{{ $customer->displayNumber() ?? 'ohne Kundennummer' }}</span></p>
        </div>
        <div class="formular-knoepfe">
            <a href="{{ route('protokoll', ['kunde', $customer->id]) }}" class="knopf knopf-klein">Protokoll</a>
            @can('verwalten')
                <a href="{{ route('kunden.edit', $customer) }}" class="knopf">Bearbeiten</a>
                @unless ($customer->is_internal)
                    <form method="POST" action="{{ route('kunden.destroy', $customer) }}"
                          data-frage="Kunde {{ $customer->name }} in den Papierkorb legen?" onsubmit="return confirm(this.dataset.frage)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="knopf knopf-gefahr">Löschen</button>
                    </form>
                @endunless
            @endcan
        </div>
    </div>

    <section class="karte">
        <h2>Stammdaten</h2>
        <dl class="daten">
            <div><dt>Adresse</dt><dd>{{ $customer->addressLine() ?: '–' }}</dd></div>
            <div><dt>Telefon</dt><dd>{{ $customer->phone ?: '–' }}</dd></div>
            <div><dt>E-Mail</dt><dd>{{ $customer->email ?: '–' }}</dd></div>
        </dl>
        @if ($customer->notes)
            <p style="margin:16px 0 0; white-space:pre-line">{{ $customer->notes }}</p>
        @endif
    </section>

    <div class="spalten-2">
        <section class="karte">
            <h2>Ansprechpartner</h2>
            @if ($customer->contacts->isEmpty())
                <p class="klein-grau" style="margin:0 0 12px">Noch keine Ansprechpartner.</p>
            @else
                <ul class="unterpunkte">
                    @foreach ($customer->contacts as $contact)
                        <li>
                            <div>
                                <strong>{{ $contact->label() }}</strong>
                                <div class="klein-grau">
                                    {{ collect([$contact->phone, $contact->email])->filter()->join(' · ') ?: 'keine Kontaktdaten' }}
                                </div>
                            </div>
                            @can('verwalten')
                                <div class="formular-knoepfe">
                                    <a href="{{ route('ansprechpartner.edit', $contact) }}" class="knopf knopf-klein">Bearbeiten</a>
                                    <form method="POST" action="{{ route('ansprechpartner.destroy', $contact) }}"
                                          data-frage="Ansprechpartner {{ $contact->name }} wirklich entfernen?"
                                          onsubmit="return confirm(this.dataset.frage)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="knopf knopf-klein knopf-gefahr">Entfernen</button>
                                    </form>
                                </div>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif

            @can('verwalten')
                {{-- Zugeklappt, damit die Seite ruhig bleibt (Mike, 10.12.2026) --}}
                <details class="aufklapp verlauf-neu" style="margin-top:16px" @if ($errors->hasAny(["name", "function", "phone", "email"]) || $customer->contacts->isEmpty()) open @endif>
                <summary class="knopf">+ Ansprechpartner hinzufügen</summary>
                <form method="POST" action="{{ route('ansprechpartner.store', $customer) }}" class="formular">
                    @csrf
                    <div class="feld-reihe">
                        <x-feld name="name" id="ap_name" label="Name" required />
                        <x-feld name="function" id="ap_function" label="Funktion" hilfe="z. B. Bauleiter, Polier" />
                    </div>
                    <div class="feld-reihe">
                        <x-feld name="phone" id="ap_phone" label="Telefon" type="tel" />
                        <x-feld name="email" id="ap_email" label="E-Mail" type="email" />
                    </div>
                    <div><button type="submit" class="knopf knopf-primaer">Hinzufügen</button></div>
                </form>
                </details>
            @endcan
        </section>

        <section class="karte">
            <div class="karte-kopf">
                <h2>Baustellen</h2>
                @can('verwalten')
                    <a href="{{ route('baustellen.create', ['kunde' => $customer->id]) }}" class="knopf knopf-klein">+ Neue Baustelle</a>
                @endcan
            </div>
            @if ($customer->constructionSites->isEmpty())
                <p class="klein-grau" style="margin:0">Noch keine Baustellen.</p>
            @else
                <ul class="unterpunkte">
                    @foreach ($customer->constructionSites as $site)
                        <li>
                            <div>
                                <a href="{{ route('baustellen.show', $site) }}"><strong>{{ $site->name }}</strong></a>
                                <span class="nummer">{{ $site->displayNumber() ?? '' }}</span>
                                <div class="klein-grau">{{ $site->addressLine() ?: 'keine Adresse' }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="karte">
            <div class="karte-kopf">
                <h2>Chargen ohne Baustelle</h2>
                @can('verwalten')
                    <a href="{{ route('chargen.create', ['kunde' => $customer->id]) }}" class="knopf knopf-klein">+ Neue Charge</a>
                @endcan
            </div>
            @if ($customer->charges->isEmpty())
                <p class="klein-grau" style="margin:0">Keine. Chargen mit Baustelle stehen bei der jeweiligen Baustelle.</p>
            @else
                <ul class="unterpunkte">
                    @foreach ($customer->charges as $charge)
                        <li>
                            <span><a href="{{ route('chargen.show', $charge) }}"><strong>{{ $charge->number }}</strong></a> · {{ $charge->material }}</span>
                            <x-status :status="$charge->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
