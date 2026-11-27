<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Charge ohne Baustelle (Mike, 27.11.2026): z. B. Privatkunden, bei denen Kunden- und
 * Baustellenadresse gleich sind. Der Kunde steht jetzt direkt an der Charge,
 * die Baustelle ist optional. Bestehende Chargen bekommen den Kunden ihrer Baustelle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('status')->constrained();
        });

        // Kunde aus der Baustelle übernehmen (auch für Chargen im Papierkorb)
        DB::table('charges')->whereNull('customer_id')->update([
            'customer_id' => DB::raw('(select customer_id from construction_sites where construction_sites.id = charges.construction_site_id)'),
        ]);

        // Baustelle optional. Sicher auch für MySQL: Verknüpfung lösen, ändern, wieder verknüpfen
        Schema::table('charges', function (Blueprint $table) {
            $table->dropForeign(['construction_site_id']);
        });
        Schema::table('charges', function (Blueprint $table) {
            $table->foreignId('construction_site_id')->nullable()->change();
        });
        Schema::table('charges', function (Blueprint $table) {
            $table->foreign('construction_site_id')->references('id')->on('construction_sites');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
