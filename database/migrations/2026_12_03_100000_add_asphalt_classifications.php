<?php

use App\Models\Classification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Einstufungen für Straßenaufbruch (Mike, 03.12.2026): eigene Leiter neben Z0 … DK III,
 * nach LfU-Merkblatt 3.4/1 (Stand 03/2019), Anhang 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classifications', function (Blueprint $table) {
            $table->string('scale', 20)->default('soil')->after('rank');
            $table->string('avv_code', 20)->nullable()->after('scale');
            $table->string('note')->nullable()->after('avv_code');
        });
        Schema::table('disposal_sites', function (Blueprint $table) {
            $table->foreignId('max_asphalt_classification_id')->nullable()->after('max_classification_id')->constrained('classifications');
        });

        Classification::ensureAsphalt();
    }

    public function down(): void
    {
        Schema::table('disposal_sites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('max_asphalt_classification_id');
        });
        Schema::table('classifications', function (Blueprint $table) {
            $table->dropColumn(['scale', 'avv_code', 'note']);
        });
    }
};
