<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kurze Fahrer-Notiz zum aktuellen Stand (z. B. "geplant: Bauschutt Kirchfeld" bei leer abgestelltem Container).
 * Die Container-Notiz (notes, z. B. "Tür klemmt") pflegt nur das Büro (Mike, 24.11.2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('containers', function (Blueprint $table) {
            $table->string('status_note')->nullable()->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('containers', function (Blueprint $table) {
            $table->dropColumn('status_note');
        });
    }
};
