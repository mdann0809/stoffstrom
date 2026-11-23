<?php

namespace App\Console\Commands;

use App\Services\DemoData;
use Illuminate\Console\Command;

/**
 * Demodaten ein- und ausschalten:
 *   php artisan stoffstrom:demodaten            (einspielen)
 *   php artisan stoffstrom:demodaten --entfernen
 * Nie auf dem Live-System!
 */
class DemoDataCommand extends Command
{
    protected $signature = 'stoffstrom:demodaten {--entfernen : Alle Demodaten wieder löschen}';

    protected $description = 'Erfundene Demodaten aus dem Entwurf einspielen oder wieder entfernen';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Demodaten sind auf dem Live-System gesperrt.');

            return self::FAILURE;
        }

        if ($this->option('entfernen')) {
            $count = DemoData::remove();
            $this->info("Demodaten entfernt ({$count} Demo-Chargen samt Kunden, Baustellen und Dateien).");

            return self::SUCCESS;
        }

        if (DemoData::exists()) {
            $this->warn('Die Demodaten sind schon eingespielt. Zum Entfernen: php artisan stoffstrom:demodaten --entfernen');

            return self::SUCCESS;
        }

        $count = DemoData::install();
        $this->info("{$count} Demo-Chargen eingespielt (Nummern DEMO-…). Alle Namen sind erfunden.");
        $this->line('Entfernen: php artisan stoffstrom:demodaten --entfernen');

        return self::SUCCESS;
    }
}
