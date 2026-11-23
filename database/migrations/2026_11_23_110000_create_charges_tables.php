<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chargen (Entsorgungsvorgänge) mit Lagerorten, Containern, Dokumenten und Verlauf.
 * Arbeitsanweisung Kap. 4.2 – 4.4.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Abrollcontainer – in Version 1 nur Nummer + Größe (Fahrer-Funktionen folgen in Stufe 3)
        Schema::create('containers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->unsignedSmallInteger('size_m3')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();             // z. B. CH-2026-0142
            $table->string('status', 20)->default('request');   // siehe App\Enums\ChargeStatus
            $table->foreignId('construction_site_id')->constrained(); // Kunde ergibt sich aus der Baustelle
            $table->foreignId('contact_id')->nullable()->constrained();
            $table->string('material');
            $table->foreignId('waste_code_id')->nullable()->constrained();
            $table->foreignId('classification_id')->nullable()->constrained();
            $table->decimal('quantity', 12, 2)->nullable();
            $table->string('quantity_unit', 5)->nullable();       // t oder m3
            $table->boolean('quantity_approx')->default(false);  // "ca."
            $table->string('sampling_by')->nullable();           // Gutachter / Labor
            $table->date('sampling_date')->nullable();
            $table->string('disposal_proof_number', 50)->nullable(); // Entsorgungsnachweis-Nr.
            $table->foreignId('disposal_site_id')->nullable()->constrained(); // Ziel
            $table->date('scheduled_date')->nullable();          // Termin der Abfuhr
            $table->boolean('scheduled_is_week')->default(false); // true = nur KW angeben
            $table->date('follow_up_date')->nullable();          // Wiedervorlage
            $table->string('not_ordered_reason')->nullable();    // Grund "Nicht beauftragt"
            $table->text('driver_notes')->nullable();            // Hinweise für Fahrer (Steckbrief)
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        // Lagerorte einer Charge (mehrere möglich, z. B. verteilt auf Container)
        Schema::create('charge_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // siehe App\Enums\LocationType
            $table->foreignId('container_id')->nullable()->constrained();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Dokumente einer Charge (Hochladen folgt in Schritt 4, die Freigabe-Regeln brauchen die Tabelle schon)
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30); // siehe App\Enums\DocumentCategory
            $table->string('original_name');
            $table->string('path')->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        // Verlauf: Statuswechsel, Systemereignisse, später Notizen, Telefonnotizen, E-Mails
        Schema::create('charge_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('type', 20);
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['charge_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charge_events');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('charge_locations');
        Schema::dropIfExists('charges');
        Schema::dropIfExists('containers');
    }
};
