<?php

/*
 * Einstellungen speziell für Stoffstrom.
 */
return [

    // Firmendaten für die Fußzeile des Steckbriefs (aus dem abgestimmten Entwurf)
    'firma' => [
        'name' => 'Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH',
        'telefon' => '08542-96040',
        'email' => 'info@kwr-alex.de',
    ],

    // Backups: Ordner (nicht öffentlich) und wie viele Tage sie aufbewahrt werden (Kap. 8)
    'backup' => [
        'ordner' => storage_path('app/backups'),
        'aufbewahren_tage' => 30,
    ],

    // Nächtliche Aufgaben (Backup, Wiedervorlagen): all-inkl-Cronjobs rufen eine Adresse auf.
    // Der geheime Schlüssel steht nur in der .env auf dem Server (CRON_TOKEN), leer = abgeschaltet.
    'cron_token' => env('CRON_TOKEN'),

    // Testserver (Mike, 15.12.2026): STOFFSTROM_TESTSYSTEM=true in der .env des Testservers zeigt
    // auf jeder Seite einen orangen Balken „TESTSYSTEM“, damit niemand Test und echten Betrieb verwechselt.
    'testsystem' => (bool) env('STOFFSTROM_TESTSYSTEM', false),
];
