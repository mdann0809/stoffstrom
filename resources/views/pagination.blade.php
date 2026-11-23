{{-- Einfache Seiten-Navigation für lange Listen --}}
@if ($paginator->hasPages())
    <nav class="seiten" aria-label="Seiten">
        @if ($paginator->onFirstPage())
            <span class="knopf knopf-klein" aria-disabled="true">‹ Zurück</span>
        @else
            <a class="knopf knopf-klein" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Zurück</a>
        @endif

        <span class="seiten-info">Seite {{ $paginator->currentPage() }} von {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="knopf knopf-klein" href="{{ $paginator->nextPageUrl() }}" rel="next">Weiter ›</a>
        @else
            <span class="knopf knopf-klein" aria-disabled="true">Weiter ›</span>
        @endif
    </nav>
@endif
