<?php

namespace App\Services;

use App\Enums\DocumentCategory;
use App\Models\Charge;
use App\Models\Document;
use App\Support\Mail\EmlParser;
use App\Support\Mail\MsgParser;
use App\Support\Mail\ParsedMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Dokumente speichern (Kap. 4.3) und den passenden Verlauf-Eintrag schreiben (Kap. 4.4).
 * E-Mails (.eml/.msg) werden zusätzlich ausgelesen und als "E-Mail" im Verlauf gezeigt.
 */
class DocumentStore
{
    /** Höchstgröße pro Datei in Kilobyte: 20 MB (abgestimmt mit Mike am 23.11.2026) */
    public const MAX_KB = 20480;

    /** Erlaubte Dateiendungen: PDF, Bilder, E-Mails, Office */
    public const EXTENSIONS = [
        'pdf', 'jpg', 'jpeg', 'png', 'heic', 'heif',
        'eml', 'msg',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv',
    ];

    public const MAIL_EXTENSIONS = ['eml', 'msg'];

    public static function isMail(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), self::MAIL_EXTENSIONS, true);
    }

    /** Bildformate für Screenshots (z. B. WhatsApp) */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'heic', 'heif'];

    /**
     * Datei speichern. $logEvent = false: kein eigener "Dokument"-Eintrag im Verlauf
     * (z. B. bei WhatsApp-Screenshots, die einen eigenen Eintrag bekommen).
     */
    public static function store(Charge $charge, UploadedFile $file, DocumentCategory $category, bool $logEvent = true): Document
    {
        $extension = strtolower($file->getClientOriginalExtension());
        // Eigener, zufälliger Dateiname – der Originalname wird nur in der Datenbank gemerkt
        $path = $file->storeAs('dokumente/'.$charge->id, Str::uuid().'.'.$extension, 'local');

        $document = $charge->documents()->create([
            'category' => $category,
            'original_name' => self::safeName($file->getClientOriginalName()),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);

        if (! $logEvent) {
            return $document;
        }

        if (in_array($extension, self::MAIL_EXTENSIONS, true)) {
            $raw = (string) file_get_contents($file->getRealPath());
            $mail = $extension === 'eml' ? EmlParser::parse($raw) : MsgParser::parse($raw);
            self::logMail($charge, $mail, $document);
        } else {
            $charge->logEvent('document', null, "{$document->original_name} hochgeladen ({$category->label()})", ['document_id' => $document->id]);
        }

        return $document;
    }

    /** E-Mail in den Verlauf (aus Datei oder von Hand eingefügt) */
    public static function logMail(Charge $charge, ?ParsedMail $mail, ?Document $document = null): void
    {
        $subject = $mail?->subject ?: ($document ? $document->original_name : 'E-Mail');
        $event = $charge->logEvent('email', $subject, $mail?->text, array_filter([
            'from' => $mail?->from,
            'to' => $mail?->to,
            'document_id' => $document?->id,
            'unreadable' => $document && $mail === null ? true : null,
        ]));

        // Im Verlauf zählt das Datum der Mail, nicht das des Hochladens
        if ($mail?->date) {
            $event->update(['occurred_at' => $mail->date]);
        }
    }

    /** Dateiname ohne Pfadangaben und Steuerzeichen */
    private static function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name);

        return Str::limit($name, 200, '') ?: 'datei';
    }
}
