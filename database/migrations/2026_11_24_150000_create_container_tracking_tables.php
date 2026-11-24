<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Container für die Fahrer (Arbeitsanweisung Kap. 6.4, Stufe 3):
 * Status, Standort, Belegungen, Fotos, Verlauf.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('containers', function (Blueprint $table) {
            $table->string('status', 20)->default('free')->after('size_m3'); // siehe App\Enums\ContainerStatus
            $table->string('location')->nullable()->after('status');
            $table->decimal('latitude', 10, 7)->nullable()->after('location');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->foreignId('notes_updated_by')->nullable()->after('notes')->constrained('users');
            $table->timestamp('notes_updated_at')->nullable()->after('notes_updated_by');
        });

        // Eine Belegung: von "Belegt" bis "Entleert – freigegeben". Charge leer = "Charge unbekannt".
        Schema::create('container_occupancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('charge_id')->nullable()->constrained();
            $table->string('location')->nullable();
            $table->timestamp('started_at');
            $table->foreignId('started_by')->nullable()->constrained('users');
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['container_id', 'ended_at']);
        });

        Schema::create('container_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('container_occupancy_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        // Verlauf eines Containers: wer hat wann was gemacht (Kap. 6.4)
        Schema::create('container_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->foreignId('charge_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('text');
            $table->timestamp('occurred_at');
            $table->timestamps();
        });

        // Wiedervorlage: an welchem Datum zuletzt eine Benachrichtigung verschickt wurde
        Schema::table('charges', function (Blueprint $table) {
            $table->date('follow_up_notified_on')->nullable()->after('follow_up_date');
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn('follow_up_notified_on');
        });
        Schema::dropIfExists('container_events');
        Schema::dropIfExists('container_photos');
        Schema::dropIfExists('container_occupancies');
        Schema::table('containers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('notes_updated_by');
            $table->dropColumn(['status', 'location', 'latitude', 'longitude', 'notes_updated_at']);
        });
    }
};
