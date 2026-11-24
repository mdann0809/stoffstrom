<?php

namespace App\Services;

use App\Models\Charge;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use ZipArchive;

/**
 * Backup Ebene 2 – Archiv-Export per Knopfdruck (Arbeitsanweisung Kap. 8):
 * ZIP mit einem PDF pro Charge (Stammdaten + Verlauf), allen Dokumenten in Ordnern
 * pro Charge und einer Excel-Gesamtliste. Mike legt das ZIP selbst in OneDrive ab.
 */
class ArchiveExport
{
    /** Chargen für den Export: alle oder nur eines Jahres (nach Anlagedatum) */
    public static function charges(?int $year = null): Collection
    {
        return Charge::with([
            'constructionSite.customer', 'contact', 'wasteCode', 'classification', 'disposalSite.operator',
            'locations.container', 'locations.heap', 'documents', 'events.user',
        ])
            ->when($year, fn ($q) => $q->whereYear('created_at', $year))
            ->orderBy('number')
            ->get();
    }

    /** Erstellt das ZIP und gibt den Pfad zurück (Datei danach selbst löschen) */
    public static function create(?int $year = null): string
    {
        $charges = self::charges($year);
        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $path = $dir.'/'.Str::uuid().'.zip';

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('ZIP-Datei konnte nicht angelegt werden.');
        }

        $folders = [];
        foreach ($charges as $charge) {
            $folder = 'Chargen/'.self::safeName($charge->number.' '.$charge->material);
            $folders[$charge->id] = $folder;

            $zip->addFromString($folder.'/'.$charge->number.' – Übersicht.pdf', self::chargePdf($charge));

            $used = [];
            foreach ($charge->documents as $document) {
                if (! $document->path || ! Storage::disk('local')->exists($document->path)) {
                    continue;
                }
                $name = self::uniqueName(self::safeName($document->original_name), $used);
                $zip->addFile(Storage::disk('local')->path($document->path), $folder.'/Dokumente/'.$name);
            }
        }

        $zip->addFromString('Gesamtliste.xlsx', self::spreadsheet($charges, $folders));
        $zip->addFromString('LIESMICH.txt', self::readme($charges->count(), $year));
        $zip->close();

        return $path;
    }

    /** PDF einer Charge: Stammdaten, Lagerorte, Dokumente, Verlauf */
    public static function chargePdf(Charge $charge): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans'); // kann Umlaute und ß
        $options->set('isRemoteEnabled', false);     // keine Aufrufe ins Internet
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('export.charge-pdf', [
            'charge' => $charge,
            'firma' => config('stoffstrom.firma.name'),
            'datum' => now()->format('d.m.Y H:i'),
        ])->render());
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    /** Excel-Gesamtliste aller exportierten Chargen */
    public static function spreadsheet(Collection $charges, array $folders = []): string
    {
        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Chargen');

        $header = [
            'Charge-Nr.', 'Status', 'Kunde', 'Baustelle', 'Material', 'AVV', 'gefährlich', 'Einstufung',
            'Menge', 'Ziel', 'Betreiber', 'Ausführung', 'Entsorgungsnachweis-Nr.', 'Termin', 'Wiedervorlage',
            'Angelegt am', 'Dokumente', 'Ordner im ZIP',
        ];
        $ws->fromArray($header, null, 'A1');
        $ws->getStyle('A1:R1')->getFont()->setBold(true);
        $ws->freezePane('A2');

        $row = 2;
        foreach ($charges as $charge) {
            $ws->fromArray([
                $charge->number,
                $charge->status->label(),
                $charge->customer()->nameWithNumber(),
                $charge->constructionSite->nameWithNumber(),
                $charge->material,
                $charge->wasteCode?->displayCode() ?? '',
                $charge->isHazardous() ? 'ja' : 'nein',
                $charge->classification?->name ?? '',
                $charge->quantityLabel() === '–' ? '' : $charge->quantityLabel(),
                $charge->disposalSite?->name ?? '',
                $charge->disposalSite?->operator?->name ?? '',
                $charge->execution_type?->label() ?? '',
                $charge->disposal_proof_number ?? '',
                $charge->scheduleLabel() === '–' ? '' : $charge->scheduleLabel(),
                $charge->follow_up_date?->format('d.m.Y') ?? '',
                $charge->created_at?->format('d.m.Y') ?? '',
                $charge->documents->count(),
                $folders[$charge->id] ?? '',
            ], null, 'A'.$row, true);
            $row++;
        }
        foreach (range('A', 'R') as $column) {
            $ws->getColumnDimension($column)->setAutoSize(true);
        }
        $ws->setAutoFilter('A1:R'.max(1, $row - 1));

        $writer = new Xlsx($sheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    private static function readme(int $count, ?int $year): string
    {
        return "Stoffstrom – Archiv-Export\r\n"
            .config('stoffstrom.firma.name')."\r\n\r\n"
            .'Erstellt am: '.now()->format('d.m.Y H:i').' von '.(auth()->user()?->name ?? '–')."\r\n"
            .'Umfang: '.($year ? "Chargen aus {$year}" : 'alle Chargen')." ({$count})\r\n\r\n"
            ."Inhalt:\r\n"
            ."- Gesamtliste.xlsx: alle Chargen in einer Tabelle (mit Filter)\r\n"
            ."- Chargen/<Nummer Material>/: Übersicht als PDF (Stammdaten und Verlauf) und alle Dokumente\r\n\r\n"
            ."Chargen im Papierkorb sind nicht enthalten.\r\n";
    }

    /** Datei- und Ordnernamen ohne Zeichen, die Windows/ZIP nicht mögen */
    public static function safeName(string $name): string
    {
        $name = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', '-', $name);
        $name = trim(preg_replace('/\s+/u', ' ', $name), ' .-');

        return Str::limit($name !== '' ? $name : 'datei', 120, '');
    }

    private static function uniqueName(string $name, array &$used): string
    {
        $candidate = $name;
        $i = 2;
        while (isset($used[mb_strtolower($candidate)])) {
            $info = pathinfo($name);
            $candidate = $info['filename'].' ('.$i++.')'.(isset($info['extension']) ? '.'.$info['extension'] : '');
        }
        $used[mb_strtolower($candidate)] = true;

        return $candidate;
    }
}
