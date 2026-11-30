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

    /** Kann dieses Foto in ein PDF umgewandelt werden? (JPG/PNG; HEIC kann der Server nicht lesen) */
    public static function isConvertibleImage(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'], true)
            && in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true);
    }

    /**
     * Fotografierte Dokumente (z. B. VE) als EIN PDF speichern, ein Foto pro A4-Seite (Mike, 27.11.2026).
     * Die Fotos selbst werden nicht aufbewahrt, nur das PDF.
     *
     * @param  UploadedFile[]  $images
     */
    public static function storeImagesAsPdf(Charge $charge, array $images, DocumentCategory $category): Document
    {
        $pages = array_values(array_filter(array_map(fn (UploadedFile $f) => self::imageForPdf($f->getRealPath()), $images)));

        $options = new \Dompdf\Options;
        $options->set('isRemoteEnabled', false);
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml(view('export.fotos-pdf', ['pages' => $pages])->render());
        $dompdf->setPaper('A4');
        $dompdf->render();
        $pdf = $dompdf->output();

        // Name z. B. "VE – fotografiert 27.11.2026 14.05.pdf"
        $label = trim(preg_replace('/\s*[(\/].*$/', '', $category->label()));
        $name = self::safeName($label.' – fotografiert '.now()->format('d.m.Y H.i').'.pdf');
        $path = 'dokumente/'.$charge->id.'/'.Str::uuid().'.pdf';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, $pdf);

        $document = $charge->documents()->create([
            'category' => $category,
            'original_name' => $name,
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => strlen($pdf),
            'uploaded_by' => auth()->id(),
        ]);
        $count = count($pages);
        $charge->logEvent('document', null, "{$name} hochgeladen ({$category->label()}) – aus {$count} ".($count === 1 ? 'Foto' : 'Fotos').' erstellt', ['document_id' => $document->id]);

        return $document;
    }

    /**
     * Ein Foto für eine PDF-Seite vorbereiten: richtig herum drehen (Handy-Lage aus EXIF),
     * höchstens 2000 px, als JPG. Gibt [Daten-URI, Breite mm, Höhe mm] zurück, passend in A4.
     */
    public static function imageForPdf(string $file, float $maxW = 190, float $maxH = 277): ?array
    {
        $info = @getimagesize($file);
        if (! $info) {
            return null;
        }
        $image = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);
        if (! $image) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $angle = match ((int) (@exif_read_data($file)['Orientation'] ?? 1)) {
                3 => 180, 6 => 270, 8 => 90, default => 0,
            };
            if ($angle) {
                $image = imagerotate($image, $angle, 0);
            }
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, 2000 / max($w, $h));
        if ($scale < 1) {
            $image = imagescale($image, (int) round($w * $scale), (int) round($h * $scale));
            [$w, $h] = [imagesx($image), imagesy($image)];
        }
        // Weißer Hintergrund (durchsichtige PNG-Flächen)
        $flat = imagecreatetruecolor($w, $h);
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, $w, $h);
        ob_start();
        imagejpeg($flat, null, 85);
        $jpeg = ob_get_clean();

        // In den Druckbereich einpassen (Standard: A4 mit 10 mm Rand = 190 × 277 mm)
        $fit = min($maxW / $w, $maxH / $h);

        return ['src' => 'data:image/jpeg;base64,'.base64_encode($jpeg), 'w' => round($w * $fit, 1), 'h' => round($h * $fit, 1)];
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
