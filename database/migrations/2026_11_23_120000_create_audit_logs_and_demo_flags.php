<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Änderungsprotokoll (Kap. 5.9) und Kennzeichen für Demodaten (Kap. 10).
 */
return new class extends Migration
{
    /** Tabellen, in denen Demodaten liegen können */
    private array $demoTables = ['customers', 'construction_sites', 'operators', 'disposal_sites', 'containers', 'charges'];

    public function up(): void
    {
        // Wer hat wann welches Feld von was auf was geändert
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('auditable_type', 100);
            $table->unsignedBigInteger('auditable_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 20); // created, updated, deleted, restored
            $table->json('changes')->nullable(); // Feld => [Bezeichnung, alt, neu]
            $table->timestamp('created_at');

            $table->index(['auditable_type', 'auditable_id']);
        });

        foreach ($this->demoTables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('is_demo')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->demoTables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('is_demo');
            });
        }
        Schema::dropIfExists('audit_logs');
    }
};
