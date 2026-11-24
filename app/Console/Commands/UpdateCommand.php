<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;

/**
 * Update auf dem Live-Server einspielen, nachdem das neue Paket entpackt wurde:
 *   php artisan stoffstrom:aktualisieren
 *
 * Macht vorher ein Backup, schaltet kurz auf "Wartung", passt die Datenbank an und
 * erneuert die Zwischenspeicher.
 */
class UpdateCommand extends Command
{
    protected $signature = 'stoffstrom:aktualisieren';

    protected $description = 'Nach dem Hochladen eines neuen Pakets: Backup, Datenbank anpassen, Zwischenspeicher erneuern';

    public function handle(): int
    {
        $this->info('Sicherheits-Backup vor dem Update …');
        $this->line('  '.basename(Backup::create()));

        $this->call('down', ['--retry' => 30]);
        try {
            $this->call('migrate', ['--force' => true]);
            $this->call('optimize:clear');
            $this->call('optimize');
        } finally {
            $this->call('up');
        }

        $this->info('Update fertig.');

        return self::SUCCESS;
    }
}
