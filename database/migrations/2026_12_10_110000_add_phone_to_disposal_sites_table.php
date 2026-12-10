<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Telefonnummer der Annahme an der Entsorgungsstelle (Mike, 10.12.2026):
 * steht auf dem Steckbrief, damit der Fahrer seine Ankunft abstimmen oder selbst nachfragen kann.
 * Meist nicht der kaufmännische Kontakt beim Betreiber.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disposal_sites', function (Blueprint $table) {
            $table->string('phone', 50)->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('disposal_sites', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
