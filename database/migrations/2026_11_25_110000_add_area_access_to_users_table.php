<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bereiche je Benutzer (Mike, 25.11.2026): Stoffstrom und/oder Verfülltagebuch.
 * Bestehende Benutzer behalten Stoffstrom, das Verfülltagebuch ist zunächst aus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('access_stoffstrom')->default(true)->after('role');
            $table->boolean('access_fill_log')->default(false)->after('access_stoffstrom');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['access_stoffstrom', 'access_fill_log']);
        });
    }
};
