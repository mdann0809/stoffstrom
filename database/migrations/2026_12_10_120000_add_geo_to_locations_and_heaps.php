<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Standort (GPS) für Lagerorte ohne Container und für Sammelhaufwerke (Mike, 10.12.2026):
 * per Google-Maps-Link oder GPS am Handy. Steht auf dem Steckbrief, damit der Fahrer
 * die richtige Charge findet und nichts verwechselt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charge_locations', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('description');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
        Schema::table('collection_heaps', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('area');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('charge_locations', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
        Schema::table('collection_heaps', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
