<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Z0 "grüne Wiese": Boden aus eindeutiger Herkunft ohne Verdacht –
 * Probenahme und Deklaration entfallen (Mike, 24.11.2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->boolean('greenfield')->default(false)->after('sampling_date');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn('greenfield');
        });
    }
};
