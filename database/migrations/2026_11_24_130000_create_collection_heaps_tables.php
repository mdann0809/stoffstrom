<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sammelhaufwerke in Grube Linden (Arbeitsanweisung Kap. 5.7, Stufe 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_heaps', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();             // JJJJ-NN, z. B. 2026-04
            $table->string('kind', 20);                          // siehe App\Enums\HeapKind
            $table->string('status', 20)->default('filling');    // siehe App\Enums\HeapStatus
            $table->string('area')->nullable();                  // Lagerfläche, z. B. "Fläche Nord"
            $table->decimal('quantity', 12, 2)->nullable();      // Menge in t (von Hand, laut WaWi)
            $table->date('quantity_as_of')->nullable();          // Stand der Menge
            $table->date('started_on')->nullable();
            $table->date('closed_on')->nullable();               // abgeschlossen -> zur Beprobung
            $table->string('sampling_by')->nullable();
            $table->date('sampling_date')->nullable();
            $table->foreignId('result_classification_id')->nullable()->constrained('classifications');
            $table->text('result_notes')->nullable();
            $table->foreignId('charge_id')->nullable()->constrained();               // Art b: die Charge der Baustelle
            $table->foreignId('follow_up_charge_id')->nullable()->constrained('charges'); // Folge-Charge Fremdentsorgung
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        // Prüfberichte / Analytik eines Haufwerks
        Schema::create('collection_heap_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_heap_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path')->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        // Lagerort "Sammelhaufwerk" an einer Charge
        Schema::table('charge_locations', function (Blueprint $table) {
            $table->foreignId('collection_heap_id')->nullable()->after('container_id')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('charge_locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collection_heap_id');
        });
        Schema::dropIfExists('collection_heap_documents');
        Schema::dropIfExists('collection_heaps');
    }
};
