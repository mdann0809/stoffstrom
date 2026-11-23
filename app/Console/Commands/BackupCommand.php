<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;

/**
 * Backup anlegen:  php artisan stoffstrom:backup
 * Lokal startet Mike das von Hand, live läuft es später nachts per Cronjob.
 */
class BackupCommand extends Command
{
    protected $signature = 'stoffstrom:backup';

    protected $description = 'Datenbank und Dokumente als ZIP sichern, Backups älter als 30 Tage löschen';

    public function handle(): int
    {
        $this->info('Backup wird erstellt …');
        $path = Backup::create();
        $size = number_format(filesize($path) / 1048576, 1, ',', '.');
        $this->info("Fertig: {$path} ({$size} MB)");

        $deleted = Backup::prune();
        if ($deleted > 0) {
            $this->line("{$deleted} alte(s) Backup(s) gelöscht (älter als ".config('stoffstrom.backup.aufbewahren_tage').' Tage).');
        }

        return self::SUCCESS;
    }
}
