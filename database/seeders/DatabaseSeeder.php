<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Grunddaten einspielen.
     *
     * Benutzer werden hier bewusst NICHT angelegt (keine Passwörter in Dateien).
     * Den ersten Admin legt Mike mit "php artisan stoffstrom:benutzer-anlegen" an.
     * Stammdaten (Gruben, Einstufungen) folgen in Schritt 2.
     */
    public function run(): void
    {
        //
    }
}
