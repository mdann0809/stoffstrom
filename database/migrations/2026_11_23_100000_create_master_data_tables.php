<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stammdaten (Arbeitsanweisung Kap. 4):
 * Einstufungen, AVV-Schlüssel, Kunden + Ansprechpartner, Baustellen,
 * Betreiber, Entsorgungsstellen.
 *
 * Nur Standard-Spaltentypen, damit es mit SQLite (lokal) und MySQL (live) läuft.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Einstufungen mit Rangfolge (kleiner Rang = besseres Material)
        Schema::create('classifications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->unsignedInteger('rank');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // AVV-Abfallschlüssel, z. B. "17 05 04"; gefährliche mit * (is_hazardous)
        Schema::create('waste_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->text('description');
            $table->boolean('is_hazardous')->default(false);
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamps();
        });

        // Kunden; number = interne Kundennummer aus der Warenwirtschaft (ohne #)
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->string('name');
            $table->string('street')->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        // Ansprechpartner eines Kunden (mehrere möglich)
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('function', 100)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Baustellen; number = interne Baustellennummer aus der Warenwirtschaft (ohne #)
        Schema::create('construction_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->string('number', 20)->nullable()->unique();
            $table->string('name');
            $table->string('street')->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('city')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Betreiber von Entsorgungsstellen (Firma/Körperschaft)
        Schema::create('operators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('street')->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Entsorgungsstellen mit den Annahme-Regeln (Kap. 5.2 / 5.3)
        Schema::create('disposal_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->nullable()->constrained();
            $table->string('name');
            $table->string('type', 100)->nullable();
            $table->string('street')->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('city')->nullable();
            $table->foreignId('max_classification_id')->nullable()->constrained('classifications');
            $table->boolean('requires_ve')->default(false);
            $table->boolean('requires_analysis')->default(false);
            $table->boolean('unit_tonnes')->default(true);
            $table->boolean('unit_cubic_meters')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposal_sites');
        Schema::dropIfExists('operators');
        Schema::dropIfExists('construction_sites');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('waste_codes');
        Schema::dropIfExists('classifications');
    }
};
