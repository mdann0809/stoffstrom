<?php

namespace App\Services;

use App\Enums\DocumentCategory;
use App\Models\Charge;
use App\Models\Document;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Abschlussbericht einer Charge (Mike, 30.11.2026): Charge-Daten, Schriftverkehr und alle
 * Dokumente in EINEM PDF, mit Inhaltsverzeichnis, das zu jedem Dokument springt.
 *
 * Ablauf (der Server kann fremde PDFs nicht zusammenfügen, es fehlen die Werkzeuge):
 * 1. Server erzeugt mit dompdf den Bericht: Deckblatt mit Inhaltsverzeichnis, Charge-Daten,
 *    Schriftverkehr und je Dokument eine Kopfseite (Fotos direkt darauf).
 * 2. Der Browser (public/js/abschlussbericht.js mit pdf-lib) fügt hinter jeder Kopfseite die
 *    Seiten des PDF-Dokuments ein, hängt E-Mails und Office-Dateien als Anhang an und legt
 *    Lesezeichen an.
 * 3. Der Browser schickt das fertige PDF zurück, es wird als Dokument der Charge gespeichert.
 */
class FinalReport
{
    /** Höchstgröße des fertigen Berichts in Kilobyte (200 MB) */
    public const MAX_KB = 204800;

    private const COMMUNICATION = ['email', 'phone', 'whatsapp', 'note'];

    /** Nicht im Bericht: der Bericht selbst und unsere Kosten der Analytik (Mike, 03.12.2026) */
    private const EXCLUDED = [DocumentCategory::FinalReport, DocumentCategory::AnalysisCost];

    /** Dokumente im Bericht: nach Kategorie (Reihenfolge des Vorgangs), darin nach Datum */
    public static function documents(Charge $charge): Collection
    {
        return $charge->documents
            ->reject(fn (Document $d) => in_array($d->category, self::EXCLUDED, true))
            ->sortBy([fn ($a, $b) => $a->category->position() <=> $b->category->position(), ['created_at', 'asc'], ['id', 'asc']])
            ->values();
    }

    /** Schriftverkehr nach Datum – ohne E-Mails, deren Datei nicht in den Bericht gehört (z. B. Kosten der Analytik) */
    public static function messages(Charge $charge): Collection
    {
        // Auch entfernte Dateien beachten: ihre E-Mail steht weiter im Verlauf
        $hidden = $charge->documents()->withTrashed()->whereIn('category', self::EXCLUDED)->pluck('id')->all();

        return $charge->events->whereIn('type', self::COMMUNICATION)
            ->reject(fn ($e) => in_array((int) ($e->data['document_id'] ?? 0), $hidden, true))
            ->sortBy([['occurred_at', 'asc'], ['id', 'asc']])
            ->values();
    }

    /** Wie das Dokument in den Bericht kommt: pdf | image | mail | file | missing */
    public static function kind(Document $document): string
    {
        if (! $document->path || ! Storage::disk('local')->exists($document->path)) {
            return 'missing';
        }
        $extension = strtolower(pathinfo($document->path, PATHINFO_EXTENSION));

        return match (true) {
            $extension === 'pdf' => 'pdf',
            in_array($extension, ['jpg', 'jpeg', 'png'], true) => 'image',
            in_array($extension, DocumentStore::MAIL_EXTENSIONS, true) => 'mail',
            default => 'file',
        };
    }

    /**
     * Bericht-Grundlage als PDF und dazu, auf welcher Seite (ab 0) jede Kopfseite steht.
     *
     * @return array{pdf: string, sections: array<string, int>, documents: array<int, array>}
     */
    public static function base(Charge $charge): array
    {
        $charge->loadMissing([
            'customer', 'constructionSite', 'commercialContact', 'contact', 'wasteCode', 'classification', 'disposalSite.operator',
            'locations.container', 'locations.heap', 'documents.uploader', 'events.user',
        ]);
        $documents = self::documents($charge);
        $events = $charge->events->sortBy([['occurred_at', 'asc'], ['id', 'asc']]);

        $items = $documents->values()->map(fn (Document $d, int $i) => [
            'doc' => $d,
            'nr' => $i + 1,
            'kind' => self::kind($d),
            'image' => self::kind($d) === 'image' ? DocumentStore::imageForPdf(Storage::disk('local')->path($d->path), 190, 215) : null,
            'mail' => $events->first(fn ($e) => $e->type === 'email' && (int) ($e->data['document_id'] ?? 0) === $d->id),
        ]);

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);

        // Seitenzahl jeder Kopfseite/jedes Abschnitts merken (Element mit id="seite-…")
        $pages = [];
        $dompdf->setCallbacks([[
            'event' => 'begin_frame',
            'f' => function ($frame, $canvas) use (&$pages) {
                $id = $frame->get_node()->attributes?->getNamedItem('id')?->nodeValue;
                if ($id && str_starts_with($id, 'seite-') && ! isset($pages[$id])) {
                    $pages[$id] = $canvas->get_page_number() - 1;
                }
            },
        ]]);

        $dompdf->loadHtml(view('export.abschlussbericht', [
            'charge' => $charge,
            'items' => $items,
            'statusEvents' => $events->where('type', 'status'),
            'messages' => self::messages($charge),
            'firma' => config('stoffstrom.firma.name'),
            'datum' => now()->format('d.m.Y H:i'),
        ])->render());
        $dompdf->setPaper('A4');
        $dompdf->render();

        return [
            'pdf' => $dompdf->output(),
            'sections' => [
                'daten' => $pages['seite-daten'] ?? 0,
                'schriftverkehr' => $pages['seite-schriftverkehr'] ?? null,
                'dokumente' => $pages['seite-dokumente'] ?? null,
            ],
            'documents' => $items->map(fn ($item) => [
                'id' => $item['doc']->id,
                'nr' => $item['nr'],
                'name' => $item['doc']->original_name,
                'category' => $item['doc']->category->label(),
                'kind' => $item['kind'],
                'page' => $pages['seite-dok-'.$item['doc']->id] ?? null,
                'url' => $item['kind'] === 'missing' ? null : route('dokumente.show', $item['doc']),
                'mime' => $item['doc']->mime_type,
            ])->all(),
        ];
    }

    /** Fertigen Bericht an der Charge speichern; ein älterer Bericht wandert in den Papierkorb */
    public static function store(Charge $charge, UploadedFile $file): Document
    {
        $charge->documents()->where('category', DocumentCategory::FinalReport)->get()->each->delete();

        $name = 'Abschlussbericht '.$charge->number.' – '.now()->format('d.m.Y').'.pdf';
        $path = $file->storeAs('dokumente/'.$charge->id, Str::uuid().'.pdf', 'local');
        $document = $charge->documents()->create([
            'category' => DocumentCategory::FinalReport,
            'original_name' => $name,
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
        $charge->logEvent('document', null, "{$name} erstellt (Abschlussbericht)", ['document_id' => $document->id]);

        return $document;
    }
}
