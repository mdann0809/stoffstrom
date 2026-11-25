<?php

use Database\Seeders\MasterDataSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * AVV Kapitel 17 vollständig übernehmen (Mike, 25.11.2026) – aus docs/stammdaten/avv.csv.
 * Nur fehlende Schlüssel werden ergänzt; vorhandene bleiben unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new MasterDataSeeder)->seedWasteCodes();
    }

    public function down(): void
    {
        // Nicht zurücknehmen: Schlüssel können schon an Chargen hängen.
    }
};
