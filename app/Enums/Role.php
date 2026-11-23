<?php

namespace App\Enums;

/**
 * Die drei Rollen in Stoffstrom (siehe Arbeitsanweisung Kap. 3).
 */
enum Role: string
{
    // Büro: darf alles (anlegen, ändern, löschen, Benutzer verwalten)
    case Full = 'full';

    // z. B. Chef, Kollegen: alles ansehen, nichts ändern
    case ReadOnly = 'read';

    // Abroll-LKW-Fahrer: nur der Container-Bereich
    case Driver = 'driver';

    /** Bezeichnung für die Oberfläche */
    public function label(): string
    {
        return match ($this) {
            self::Full => 'Vollzugriff',
            self::ReadOnly => 'Nur lesen',
            self::Driver => 'Fahrer',
        };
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
