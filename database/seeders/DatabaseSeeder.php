<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Grunddaten einspielen:  php artisan db:seed
     *
     * Benutzer werden hier bewusst NICHT angelegt (keine Passwörter in Dateien).
     * Den ersten Admin legt Mike mit "php artisan stoffstrom:benutzer-anlegen" an.
     */
    public function run(): void
    {
        $this->call(MasterDataSeeder::class);
    }
}
