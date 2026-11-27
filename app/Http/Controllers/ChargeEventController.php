<?php

namespace App\Http\Controllers;

use App\Enums\DocumentCategory;
use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ChargeEvent;
use App\Services\DocumentStore;
use App\Support\Mail\ParsedMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Neue Einträge im Verlauf (Kap. 4.4): Notiz, Telefonnotiz, E-Mail, WhatsApp. Nur Vollzugriff.
 */
class ChargeEventController extends Controller
{
    public function store(Request $request, Charge $charge): RedirectResponse
    {
        $type = $request->validate(['type' => ['required', Rule::in(['note', 'phone', 'email', 'whatsapp'])]])['type'];

        match ($type) {
            'note' => $this->storeNote($request, $charge),
            'phone' => $this->storePhone($request, $charge),
            'email' => $this->storeEmail($request, $charge),
            'whatsapp' => $this->storeWhatsApp($request, $charge),
        };

        return redirect()->to(route('chargen.show', $charge).'#verlauf')->with('status', 'Eintrag wurde gespeichert.');
    }

    /**
     * Selbst geschriebenen Eintrag löschen (Mike, 25.11.2026): jeder mit Vollzugriff.
     * Im Verlauf bleibt ein kurzer Vermerk, der Inhalt kommt ins Änderungsprotokoll.
     * Angehängte Dateien (E-Mail, Screenshots) bleiben unter "Dokumente".
     */
    public function destroy(Charge $charge, ChargeEvent $event): RedirectResponse
    {
        abort_unless((int) $event->charge_id === (int) $charge->id && $event->isDeletable(), 404);

        $label = $event->typeLabel();
        $when = $event->occurred_at->format('d.m.Y H:i');

        if (AuditLog::$enabled) {
            AuditLog::create([
                'auditable_type' => Charge::class,
                'auditable_id' => $charge->id,
                'user_id' => auth()->id(),
                'event' => 'event_deleted',
                'changes' => [
                    'type' => ['Art', $label, '–'],
                    'occurred_at' => ['Datum', $when, '–'],
                    'author' => ['Geschrieben von', $event->user?->name ?? '–', '–'],
                    'content' => ['Inhalt', $event->auditText(), '–'],
                ],
                'created_at' => now(),
            ]);
        }

        $event->delete();
        $charge->logEvent('system', "{$label} gelöscht", "Eintrag vom {$when} – Inhalt steht im Änderungsprotokoll.");

        return redirect()->to(route('chargen.show', $charge).'#verlauf')->with('status', "{$label} wurde gelöscht.");
    }

    private function storeNote(Request $request, Charge $charge): void
    {
        // Text oder Fotos – eins von beiden muss da sein (Fotos an Notizen: Mike, 27.11.2026)
        $data = $request->validate(['body' => ['required_without:ev_photos', 'nullable', 'string', 'max:10000']] + $this->photoRules(), $this->photoMessages(), ['body' => 'Notiz', 'ev_photos' => 'Fotos']);
        $charge->logEvent('note', null, $data['body'] ?? null, array_filter(['document_ids' => $this->storePhotos($request, $charge)]));
    }

    /** Fotos an Notiz und Telefonnotiz (Mike, 27.11.2026): als Dokument „Foto“, erscheinen auch im Bereich „Fotos“ */
    private function photoRules(): array
    {
        return [
            'ev_photos' => ['nullable', 'array', 'max:10'],
            'ev_photos.*' => ['file', 'max:'.DocumentStore::MAX_KB, 'extensions:'.implode(',', DocumentStore::IMAGE_EXTENSIONS)],
        ];
    }

    private function photoMessages(): array
    {
        return [
            'body.required_without' => 'Bitte einen Text schreiben oder ein Foto anhängen.',
            'ev_photos.max' => 'Höchstens 10 Fotos auf einmal.',
            'ev_photos.*.extensions' => 'Bitte Fotos (JPG, PNG oder HEIC) wählen.',
            'ev_photos.*.max' => 'Ein Foto ist größer als 20 MB.',
        ];
    }

    /** @return int[] IDs der gespeicherten Fotos */
    private function storePhotos(Request $request, Charge $charge): array
    {
        return array_map(
            fn ($file) => DocumentStore::store($charge, $file, DocumentCategory::Photo, logEvent: false)->id,
            $request->file('ev_photos', []),
        );
    }

    /** Telefonnotiz: Datum, Gesprächspartner, Thema, Inhalt */
    private function storePhone(Request $request, Charge $charge): void
    {
        $data = $request->validate([
            'phone_at' => ['nullable', 'date'],
            'phone_partner' => ['required', 'string', 'max:255'],
            'phone_topic' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
        ] + $this->photoRules(), $this->photoMessages(), [
            'phone_at' => 'Datum', 'phone_partner' => 'Gesprächspartner', 'phone_topic' => 'Thema', 'body' => 'Inhalt', 'ev_photos' => 'Fotos',
        ]);

        $event = $charge->logEvent('phone', $data['phone_topic'] ?? null, $data['body'] ?? null, array_filter([
            'partner' => $data['phone_partner'],
            'document_ids' => $this->storePhotos($request, $charge),
        ]));
        if (! empty($data['phone_at'])) {
            $event->update(['occurred_at' => Carbon::parse($data['phone_at'])]);
        }
    }

    /**
     * WhatsApp-Nachricht als Screenshot (Mike, 24.11.2026): ein oder mehrere Bilder,
     * dazu optional mit wem, Datum und kurzer Inhalt.
     */
    private function storeWhatsApp(Request $request, Charge $charge): void
    {
        $data = $request->validate([
            'wa_files' => ['required', 'array', 'max:10'],
            'wa_files.*' => ['file', 'max:'.DocumentStore::MAX_KB, 'extensions:'.implode(',', DocumentStore::IMAGE_EXTENSIONS)],
            'wa_partner' => ['nullable', 'string', 'max:255'],
            'wa_at' => ['nullable', 'date'],
            'body' => ['nullable', 'string', 'max:10000'],
        ], [
            'wa_files.required' => 'Bitte mindestens einen Screenshot der WhatsApp-Nachricht auswählen.',
            'wa_files.*.extensions' => 'Bitte Screenshots als Bild (JPG, PNG oder HEIC) wählen.',
            'wa_files.*.max' => 'Ein Screenshot ist größer als 20 MB.',
        ], [
            'wa_files' => 'Screenshot', 'wa_partner' => 'Mit wem', 'wa_at' => 'Datum', 'body' => 'Inhalt',
        ]);

        $ids = [];
        foreach ($request->file('wa_files') as $file) {
            $ids[] = DocumentStore::store($charge, $file, DocumentCategory::Other, logEvent: false)->id;
        }

        $event = $charge->logEvent('whatsapp', null, $data['body'] ?? null, array_filter([
            'partner' => $data['wa_partner'] ?? null,
            'document_ids' => $ids,
        ]));
        if (! empty($data['wa_at'])) {
            $event->update(['occurred_at' => Carbon::parse($data['wa_at'])]);
        }
    }

    /** E-Mail: als Datei (.eml/.msg) oder Text eingefügt */
    private function storeEmail(Request $request, Charge $charge): void
    {
        $data = $request->validate([
            'mail_file' => ['nullable', 'file', 'max:'.DocumentStore::MAX_KB, 'extensions:eml,msg'],
            'mail_subject' => ['nullable', 'string', 'max:255'],
            'mail_from' => ['nullable', 'string', 'max:255'],
            'mail_at' => ['nullable', 'date'],
            'body' => ['nullable', 'string', 'max:20000'],
        ], [
            'mail_file.extensions' => 'Bitte eine E-Mail-Datei (.eml oder .msg) wählen.',
        ], [
            'mail_file' => 'E-Mail-Datei', 'mail_subject' => 'Betreff', 'mail_from' => 'Absender', 'mail_at' => 'Datum', 'body' => 'Text',
        ]);

        if ($request->hasFile('mail_file')) {
            DocumentStore::store($charge, $request->file('mail_file'), DocumentCategory::Other);

            return;
        }

        if (blank($data['mail_subject'] ?? null) && blank($data['body'] ?? null)) {
            throw ValidationException::withMessages(['mail_subject' => 'Bitte eine E-Mail-Datei wählen oder Betreff bzw. Text einfügen.']);
        }

        DocumentStore::logMail($charge, new ParsedMail(
            subject: $data['mail_subject'] ?? null,
            from: $data['mail_from'] ?? null,
            date: ! empty($data['mail_at']) ? Carbon::parse($data['mail_at']) : null,
            text: $data['body'] ?? null,
        ));
    }
}
