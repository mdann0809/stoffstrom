<?php

namespace App\Enums;

/**
 * Die Rollen in Stoffstrom (siehe Arbeitsanweisung Kap. 3).
 * "Mitarbeiter" kam am 25.11.2026 dazu (Wunsch 13).
 */
enum Role: string
{
    // Büro: darf alles (anlegen, ändern, löschen, Benutzer verwalten, Backup, endgültig löschen)
    case Full = 'full';

    // Büro: arbeitet wie Vollzugriff, aber ohne fremde Benutzer, ohne endgültig löschen,
    // ohne Datensicherung und ohne Archiv-Export (Mike, 25.11.2026)
    case Employee = 'employee';

    // z. B. Chef, Kollegen: alles ansehen, nichts ändern
    case ReadOnly = 'read';

    // Abroll-LKW-Fahrer: nur der Container-Bereich
    case Driver = 'driver';

    /** Bezeichnung für die Oberfläche */
    public function label(): string
    {
        return match ($this) {
            self::Full => 'Vollzugriff',
            self::Employee => 'Mitarbeiter',
            self::ReadOnly => 'Nur lesen',
            self::Driver => 'Fahrer',
        };
    }

    /** Darf Daten anlegen und ändern (Vollzugriff und Mitarbeiter) */
    public function canEdit(): bool
    {
        return $this === self::Full || $this === self::Employee;
    }

    /** Liste für Auswahlfelder: Wert => Bezeichnung */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $role) {
            $options[$role->value] = $role->label();
        }

        return $options;
    }
}
