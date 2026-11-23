{{-- Umschalter zwischen Entsorgungsstellen und Betreibern --}}
<nav class="menue" aria-label="Unterbereich" style="flex-grow:0">
    <a href="{{ route('entsorgungsstellen.index') }}" @class(['aktiv' => request()->routeIs('entsorgungsstellen.*')])>Entsorgungsstellen</a>
    <a href="{{ route('betreiber.index') }}" @class(['aktiv' => request()->routeIs('betreiber.*')])>Betreiber</a>
</nav>
