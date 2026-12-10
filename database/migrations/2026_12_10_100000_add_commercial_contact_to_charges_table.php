<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Zwei Ansprechpartner je Charge (Mike, 10.12.2026): kaufmännischer Ansprechpartner
 * (Angebot, Auftrag, Rechnung) und Kontakt vor Ort auf der Baustelle.
 * Der bisherige Ansprechpartner (contact_id) stand schon als „Vor Ort“ im Steckbrief
 * und bleibt der Kontakt vor Ort; der kaufmännische kommt neu dazu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->foreignId('commercial_contact_id')->nullable()->after('construction_site_id')->constrained('contacts');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropConstrainedForeignId('commercial_contact_id');
        });
    }
};
