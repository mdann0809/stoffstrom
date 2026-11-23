<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ausführung von Transport/Entsorgung: Regie, Leistung oder Festpreis
 * (wichtig für die Fahrer, Vorgabe Mike 23.11.2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->string('execution_type', 20)->nullable()->after('disposal_site_id');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn('execution_type');
        });
    }
};
