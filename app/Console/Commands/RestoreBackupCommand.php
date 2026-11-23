<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;

/**
 * Backup wieder einspielen:  php artisan stoffstrom:backup-wiederherstellen
 * Ohne Angabe wird das neueste Backup genommen. Vorher wird automatisch
 * noch ein Sicherheits-Backup des aktuellen Stands angelegt.
 */
class RestoreBackupCommand extends Command
{
    protected $signature = 'stoffstrom:backup-wiederherstellen
                            {datei? : Pfad oder Dateiname des Backups (ohne Angabe: das neueste)}
                            {--force : Ohne Rückfrage}';

    protected $description = 'Ein Backup wieder einspielen (ersetzt alle Daten und Dokumente)';

    public function handle(): int
    {
        $path = $this->argument('datei');
        if ($path && ! is_file($path)) {
            $path = Backup::folder().DIRECTORY_SEPARATOR.basename($path);
        }
        $path ??= Backup::all()[0] ?? null;

        if (! $path || ! is_file($path)) {
            $this->error('Kein Backup gefunden. Vorhandene Backups liegen in: '.Backup::folder());

            return self::FAILURE;
        }

        $this->warn('ACHTUNG: Alle jetzigen Daten und Dokumente werden durch das Backup ersetzt:');
        $this->line('  '.$path);
        if (! $this->option('force') && ! $this->confirm('Wirklich wiederherstellen?', false)) {
            $this->line('Abgebrochen, nichts geändert.');

            return self::SUCCESS;
        }

        $safety = Backup::create();
        $this->line("Sicherheits-Backup des bisherigen Stands: {$safety}");

        $info = Backup::restore($path);
        $this->info('Wiederhergestellt: Stand vom '.($info['erstellt'] ?? '?').', '.($info['dokumente'] ?? 0).' Dokumente.');
        $this->line('Alle Benutzer wurden abgemeldet und müssen sich neu anmelden.');

        return self::SUCCESS;
    }
}
