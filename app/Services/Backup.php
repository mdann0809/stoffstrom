<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Classification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Backup Ebene 1 (Kap. 8): Datenbank + Dokumente als ZIP in einem nicht öffentlichen Ordner.
 *
 * Die Datenbank wird Tabelle für Tabelle als JSON gesichert. So lässt sich ein Backup
 * sowohl in SQLite (lokal) als auch in MySQL (live) wieder einspielen.
 * Bei SQLite liegt zusätzlich eine Kopie der Datenbank-Datei im ZIP.
 */
class Backup
{
    /** Gesicherte Tabellen – in dieser Reihenfolge wieder einspielen (wegen Verknüpfungen) */
    public const TABLES = [
        'users', 'classifications', 'waste_codes', 'operators', 'disposal_sites',
        'customers', 'contacts', 'construction_sites', 'containers',
        'charges', 'collection_heaps', 'collection_heap_documents', 'charge_locations', 'documents', 'charge_events',
        'container_occupancies', 'container_photos', 'container_events', 'notifications', 'audit_logs',
    ];

    public static function folder(): string
    {
        return config('stoffstrom.backup.ordner');
    }

    /** Neues Backup anlegen, gibt den Pfad der ZIP-Datei zurück */
    public static function create(): string
    {
        File::ensureDirectoryExists(self::folder());
        // Eindeutiger Name – nie ein vorhandenes Backup überschreiben (z. B. zwei Backups in derselben Sekunde)
        $base = self::folder().DIRECTORY_SEPARATOR.'stoffstrom-backup-'.now()->format('Y-m-d_His');
        $path = $base.'.zip';
        for ($i = 2; is_file($path); $i++) {
            $path = "{$base}-{$i}.zip";
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("ZIP-Datei konnte nicht angelegt werden: {$path}");
        }

        // 1. Datenbank als JSON, je Tabelle eine Datei
        $counts = [];
        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            $counts[$table] = count($rows);
            $zip->addFromString("datenbank/{$table}.json", json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }

        // 2. Bei SQLite zusätzlich die ganze Datenbank-Datei (sichere Kopie per VACUUM INTO)
        $tempDb = null;
        if (DB::getDriverName() === 'sqlite' && config('database.connections.sqlite.database') !== ':memory:') {
            $tempDb = tempnam(sys_get_temp_dir(), 'stoffstrom').'.sqlite';
            DB::statement('VACUUM INTO ?', [$tempDb]);
            $zip->addFile($tempDb, 'datenbank/database.sqlite');
        }

        // 3. Dokumente
        $disk = Storage::disk('local');
        $files = $disk->allFiles('dokumente');
        foreach ($files as $file) {
            $zip->addFile($disk->path($file), $file);
        }

        // 4. Beschreibung des Backups
        $zip->addFromString('backup-info.json', json_encode([
            'erstellt' => now()->format('d.m.Y H:i:s'),
            'datenbank' => DB::getDriverName(),
            'tabellen' => $counts,
            'dokumente' => count($files),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $zip->close();
        if ($tempDb) {
            @unlink($tempDb);
        }

        return $path;
    }

    /** Backups löschen, die älter als die Aufbewahrungszeit sind. Gibt die Anzahl zurück. */
    public static function prune(?int $days = null): int
    {
        $days ??= (int) config('stoffstrom.backup.aufbewahren_tage');
        $limit = now()->subDays($days)->getTimestamp();
        $deleted = 0;
        foreach (glob(self::folder().DIRECTORY_SEPARATOR.'stoffstrom-backup-*.zip') ?: [] as $file) {
            if (filemtime($file) < $limit) {
                @unlink($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /** @return array<int, string> Pfade aller Backups, neueste zuerst */
    public static function all(): array
    {
        $files = glob(self::folder().DIRECTORY_SEPARATOR.'stoffstrom-backup-*.zip') ?: [];
        // Neueste zuerst (nach Änderungszeit, bei Gleichstand nach Name)
        usort($files, fn ($a, $b) => [filemtime($b), $b] <=> [filemtime($a), $a]);

        return $files;
    }

    /**
     * Backup wieder einspielen: ersetzt ALLE Daten und Dokumente durch den Stand im Backup.
     * Die Datenbank-Struktur muss vorhanden sein (php artisan migrate).
     */
    public static function restore(string $path): array
    {
        $zip = new ZipArchive;
        if (! is_file($path) || $zip->open($path) !== true) {
            throw new RuntimeException("Backup-Datei nicht gefunden oder beschädigt: {$path}");
        }
        $info = json_decode((string) $zip->getFromName('backup-info.json'), true);
        if (! is_array($info)) {
            $zip->close();
            throw new RuntimeException('Das ist kein Stoffstrom-Backup (backup-info.json fehlt).');
        }

        // Datenbank
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($zip) {
                foreach (array_reverse(self::TABLES) as $table) {
                    DB::table($table)->delete();
                }
                foreach (self::TABLES as $table) {
                    $json = $zip->getFromName("datenbank/{$table}.json");
                    $rows = $json === false ? [] : json_decode($json, true);
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
                // Backups von vor dem 27.11.2026 kennen den Kunden an der Charge noch nicht
                Charge::fillCustomerFromSite();
                // Backups von vor dem 03.12.2026 kennen die Einstufungen für Straßenaufbruch noch nicht
                Classification::ensureAsphalt();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Dokumente: alten Ordner leeren, Dateien aus dem Backup auspacken
        $disk = Storage::disk('local');
        $disk->deleteDirectory('dokumente');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! str_starts_with($name, 'dokumente/') || str_ends_with($name, '/') || str_contains($name, '..')) {
                continue;
            }
            $disk->put($name, $zip->getFromIndex($i));
        }
        $zip->close();

        // Alle Anmeldungen beenden
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }

        return $info;
    }
}
