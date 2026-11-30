<?php

namespace App\Http\Controllers;

use App\Enums\DocumentCategory;
use App\Models\Charge;
use App\Models\Document;
use App\Services\ChargeRules;
use App\Services\DocumentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dokumente einer Charge.
 * Hochladen/Entfernen: nur Vollzugriff. Öffnen: Büro (Vollzugriff + Nur lesen), nie Fahrer.
 */
class DocumentController extends Controller
{
    public function store(Request $request, Charge $charge): RedirectResponse
    {
        $request->validate([
            'category' => ['required', Rule::enum(DocumentCategory::class)->except([DocumentCategory::FinalReport])],
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:'.DocumentStore::MAX_KB, 'extensions:'.implode(',', DocumentStore::EXTENSIONS)],
        ], [
            'files.required' => 'Bitte mindestens eine Datei auswählen oder hineinziehen.',
            'files.*.max' => 'Eine Datei ist größer als 20 MB.',
            'files.*.extensions' => 'Dieser Dateityp ist nicht erlaubt. Erlaubt sind PDF, Fotos (JPG, PNG, HEIC), E-Mails (.eml, .msg) und Office-Dateien.',
            'files.*.uploaded' => 'Eine Datei konnte nicht hochgeladen werden (vermutlich zu groß).',
        ]);

        $category = DocumentCategory::from($request->input('category'));
        $names = [];
        $files = $request->file('files');

        // Fotografierte Dokumente (z. B. VE abfotografiert) werden zu EINEM PDF, ein Foto pro Seite
        // (Mike, 27.11.2026). Nicht bei der Kategorie "Foto" – das sind echte Fotos.
        if ($category !== DocumentCategory::Photo) {
            $images = array_values(array_filter($files, fn ($f) => DocumentStore::isConvertibleImage($f)));
            if ($images !== []) {
                $names[] = DocumentStore::storeImagesAsPdf($charge, $images, $category)->original_name;
                $files = array_filter($files, fn ($f) => ! in_array($f, $images, true));
            }
        }

        foreach ($files as $file) {
            // Eine E-Mail ist kein Foto: dann unter "Sonstiges" ablegen
            $fileCategory = DocumentStore::isMail($file) && $category === DocumentCategory::Photo
                ? DocumentCategory::Other
                : $category;
            $names[] = DocumentStore::store($charge, $file, $fileCategory)->original_name;
        }

        $message = count($names) === 1 ? "„{$names[0]}“ wurde hochgeladen." : count($names).' Dateien wurden hochgeladen.';
        if ($request->boolean('set_status')) {
            $message .= ' '.$this->advanceStatus($charge, $category);
        }

        $anchor = $category === DocumentCategory::Photo ? '#fotos' : '#dokumente';

        return redirect()->to(route('chargen.show', $charge).$anchor)->with('status', $message);
    }

    /** Häkchen "Status auf … setzen" beim Hochladen (Mike, 25.11.2026) – mit den gleichen Prüfungen wie "Status ändern" */
    private function advanceStatus(Charge $charge, DocumentCategory $category): string
    {
        $charge->unsetRelation('documents');
        $offer = ChargeRules::uploadStatusOffer($charge, $category);
        if ($offer === null) {
            return '';
        }

        $new = $offer['status'];
        if (($reason = ChargeRules::statusBlockReason($charge, $new)) !== null) {
            return 'Status nicht geändert: '.$reason;
        }

        $old = $charge->status;
        $charge->status = $new;
        $charge->save();
        $charge->logEvent('status', 'Nach Hochladen', null, ['from' => $old->value, 'to' => $new->value]);

        return "Status geändert: {$old->label()} → {$new->label()}";
    }

    /** Dokument öffnen bzw. herunterladen – nur nach Login (Route) */
    public function show(Document $document): StreamedResponse
    {
        abort_unless($document->path && Storage::disk('local')->exists($document->path), 404);

        // PDFs und Bilder im Browser anzeigen, alles andere herunterladen
        $inline = in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true);
        $disposition = $inline ? 'inline' : 'attachment';

        return Storage::disk('local')->response($document->path, $document->original_name, [
            'Content-Type' => $inline ? $document->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }

    /** Dokument entfernen (Papierkorb – Datei bleibt erhalten) */
    public function destroy(Document $document): RedirectResponse
    {
        $document->delete();
        $document->charge->logEvent('document', null, "{$document->original_name} entfernt", ['document_id' => $document->id]);

        return redirect()->to(route('chargen.show', $document->charge_id).'#dokumente')
            ->with('status', "„{$document->original_name}“ wurde entfernt.");
    }
}
