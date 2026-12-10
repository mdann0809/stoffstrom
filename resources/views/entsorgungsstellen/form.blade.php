@extends('layouts.app')

@section('titel', $site->exists ? 'Entsorgungsstelle bearbeiten' : 'Neue Entsorgungsstelle')
@section('inhalt-klasse', 'inhalt-schmal')

@section('inhalt')
    <div>
        <nav class="pfad" aria-label="Pfad">
            <a href="{{ route('entsorgungsstellen.index') }}">Entsorgungsstellen</a><span>›</span>
            <span>{{ $site->exists ? $site->name : 'Neu' }}</span>
        </nav>
        <h1>{{ $site->exists ? 'Entsorgungsstelle bearbeiten' : 'Neue Entsorgungsstelle' }}</h1>
    </div>

    <section class="karte">
        <form method="POST" class="formular"
              action="{{ $site->exists ? route('entsorgungsstellen.update', $site) : route('entsorgungsstellen.store') }}">
            @csrf
            @if ($site->exists) @method('PUT') @endif
            <x-fehlerliste />

            <div class="feld-reihe">
                <x-feld name="name" label="Name" :value="$site->name" required />
                <x-feld name="type" label="Typ" :value="$site->type" hilfe="z. B. Verfüllung, Deponie, Sortieranlage" />
            </div>

            <div class="feld">
                <label for="operator_id">Betreiber</label>
                <select id="operator_id" name="operator_id">
                    <option value="">– keiner / unbekannt –</option>
                    @foreach ($operators as $operator)
                        <option value="{{ $operator->id }}" @selected((string) old('operator_id', $site->operator_id) === (string) $operator->id)>{{ $operator->name }}</option>
                    @endforeach
                </select>
                <span class="hilfe">Betreiber fehlt? <a href="{{ route('betreiber.create') }}">Neuen Betreiber anlegen</a></span>
            </div>

            <x-feld name="street" label="Straße und Hausnummer" :value="$site->street" />
            <div class="feld-reihe">
                <x-feld name="zip" label="PLZ" :value="$site->zip" inputmode="numeric" />
                <x-feld name="city" label="Ort" :value="$site->city" />
            </div>
            {{-- Mike, 10.12.2026: für den Fahrer, meist nicht der kaufmännische Kontakt beim Betreiber --}}
            <x-feld name="phone" label="Telefon Annahme (für Fahrer)" type="tel" :value="$site->phone"
                    hilfe="Steht auf dem Steckbrief: Der Fahrer kann seine Ankunft abstimmen oder selbst nachfragen. Meist nicht der kaufmännische Kontakt." />

            <hr class="trenner">
            <h2 style="margin:0; font-size:16px; color:var(--dunkelblau)">Annahme-Regeln</h2>

            <div class="feld">
                <label for="max_classification_id">Annahme bis Einstufung (höchstens)</label>
                <select id="max_classification_id" name="max_classification_id">
                    <option value="">– keine Grenze –</option>
                    @foreach ($classifications->where('scale', 'soil') as $classification)
                        <option value="{{ $classification->id }}" @selected((string) old('max_classification_id', $site->max_classification_id) === (string) $classification->id)>{{ $classification->name }}</option>
                    @endforeach
                </select>
                <span class="hilfe">Liegt die Einstufung einer Charge darüber, zeigt die App eine Warnung.</span>
            </div>

            <div class="feld">
                <label for="max_asphalt_classification_id">Straßenaufbruch: Annahme bis (höchstens)</label>
                <select id="max_asphalt_classification_id" name="max_asphalt_classification_id">
                    <option value="">– keine Angabe –</option>
                    @foreach ($classifications->where('scale', 'asphalt') as $classification)
                        <option value="{{ $classification->id }}" @selected((string) old('max_asphalt_classification_id', $site->max_asphalt_classification_id) === (string) $classification->id)>{{ $classification->name }}</option>
                    @endforeach
                </select>
                <span class="hilfe">Ohne Angabe warnt die App bei Straßenaufbruch nicht.</span>
            </div>

            <x-haken name="is_own" label="Eigene Grube / eigenes Lager (wir sind selbst der Entsorger – Pflicht-Ziel bei Z0 und Z1.1)" :checked="$site->is_own" />
            <x-haken name="requires_ve"label="VE erforderlich (Verantwortliche Erklärung an jeder Charge)" :checked="$site->requires_ve" />
            <x-haken name="requires_analysis" label="Analytik erforderlich (Deklaration/Analytik an jeder Charge, außer bei Sammelhaufwerk)" :checked="$site->requires_analysis" />

            <div class="feld">
                <span class="label">Erlaubte Mengeneinheiten</span>
                <x-haken name="unit_tonnes" label="Tonnen (t)" :checked="$site->unit_tonnes" />
                <x-haken name="unit_cubic_meters" label="Kubikmeter (m³)" :checked="$site->unit_cubic_meters" />
            </div>

            <x-feld name="notes" label="Notizen" type="textarea" :value="$site->notes" />

            <div class="formular-knoepfe">
                <button type="submit" class="knopf knopf-primaer">{{ $site->exists ? 'Speichern' : 'Entsorgungsstelle anlegen' }}</button>
                <a href="{{ route('entsorgungsstellen.index') }}" class="knopf">Abbrechen</a>
            </div>
        </form>
    </section>
@endsection
