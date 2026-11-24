<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Eigene Grube / eigenes Lager: Bei Z0 und Z1.1 sind immer wir der Entsorger (Mike, 24.11.2026).
 * Bestehende Entsorgungsstellen unseres Betriebs werden dabei als "eigene" markiert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disposal_sites', function (Blueprint $table) {
            $table->boolean('is_own')->default(false)->after('max_classification_id');
        });

        $ownOperatorIds = DB::table('operators')
            ->where('name', 'Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH')
            ->pluck('id');
        DB::table('disposal_sites')->whereIn('operator_id', $ownOperatorIds)->update(['is_own' => true]);
    }

    public function down(): void
    {
        Schema::table('disposal_sites', function (Blueprint $table) {
            $table->dropColumn('is_own');
        });
    }
};
