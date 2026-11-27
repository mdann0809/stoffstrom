{{-- Bilder eines Verlauf-Eintrags (WhatsApp-Screenshots, Fotos an Notizen). Braucht $ids, $charge, $alt --}}
@if (! empty($ids))
    <div class="wa-bilder">
        @foreach ($ids as $docId)
            @if ($bild = $charge->documents->firstWhere('id', $docId))
                @if (in_array($bild->mime_type, ['image/jpeg', 'image/png'], true))
                    <a href="{{ route('dokumente.show', $bild) }}" target="_blank" rel="noopener" title="Groß anzeigen">
                        <img src="{{ route('dokumente.show', $bild) }}" alt="{{ $alt }} {{ $loop->iteration }}" loading="lazy">
                    </a>
                @else
                    <a href="{{ route('dokumente.show', $bild) }}" class="klein-grau">📎 {{ $bild->original_name }}</a>
                @endif
            @endif
        @endforeach
    </div>
@endif
