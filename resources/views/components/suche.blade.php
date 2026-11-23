{{-- Suchfeld über einer Liste. Beispiel: <x-suche platzhalter="Name oder #Nummer …" /> --}}
@props(['platzhalter' => 'Suchen …'])

<form method="GET" class="suchleiste" role="search">
    <label for="q" class="sr-only">Suche</label>
    <div class="suchfeld">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#55636f" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>
        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="{{ $platzhalter }}">
    </div>
    <button type="submit" class="knopf">Suchen</button>
    @if (request('q'))
        <a href="{{ url()->current() }}" class="knopf">Alle anzeigen</a>
    @endif
</form>
