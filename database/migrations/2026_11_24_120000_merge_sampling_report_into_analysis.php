<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Das Probenahmeprotokoll ist immer Teil der Deklaration (Mike, 24.11.2026):
 * evtl. schon abgelegte Probenahmeprotokolle werden zu "Deklaration / Analytik".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('documents')->where('category', 'sampling_report')->update(['category' => 'analysis']);
    }

    public function down(): void
    {
        // nicht umkehrbar: die Zuordnung ist danach nicht mehr bekannt
    }
};
