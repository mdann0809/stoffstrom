<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Services\ArchiveExport;
use App\Services\Backup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export & Backup (Kap. 8) – nur Vollzugriff.
 * Ebene 1: Backups (automatisch nachts, hier auch von Hand) zum Herunterladen.
 * Ebene 2: Archiv-Export als ZIP (PDF pro Charge, Dokumente, Excel-Gesamtliste).
 */
class ExportController extends Controller
{
    public function index(): View
    {
        $years = Charge::query()->pluck('created_at')->filter()->map(fn ($d) => (int) $d->format('Y'))->unique()->sortDesc()->values();

        return view('export.index', [
            'years' => $years,
            'chargeCount' => Charge::count(),
            'backups' => collect(Backup::all())->map(fn ($path) => [
                'name' => basename($path),
                'size' => filesize($path),
                'time' => filemtime($path),
            ]),
            'keepDays' => (int) config('stoffstrom.backup.aufbewahren_tage'),
        ]);
    }

    /** Archiv-Export herunterladen */
    public function archive(Request $request): BinaryFileResponse
    {
        $year = $request->validate(['jahr' => ['nullable', 'integer', 'min:2000', 'max:2100']])['jahr'] ?? null;
        @set_time_limit(600);

        $path = ArchiveExport::create($year ? (int) $year : null);
        $name = 'Stoffstrom-Archiv-'.($year ?: 'alle').'-'.now()->format('Y-m-d').'.zip';

        return response()->download($path, $name, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /** Backup jetzt erstellen */
    public function backup(): RedirectResponse
    {
        @set_time_limit(600);
        $path = Backup::create();
        Backup::prune();

        return redirect()->route('export')->with('status', 'Backup erstellt: '.basename($path));
    }

    /** Backup herunterladen (nur Dateien aus dem Backup-Ordner) */
    public function download(string $name): BinaryFileResponse
    {
        abort_unless(preg_match('/^stoffstrom-backup-[0-9_\-]+\.zip$/', $name) === 1, 404);
        $path = collect(Backup::all())->first(fn ($p) => basename($p) === $name);
        abort_unless($path !== null, 404);

        return response()->download($path, $name, ['Content-Type' => 'application/zip']);
    }
}
