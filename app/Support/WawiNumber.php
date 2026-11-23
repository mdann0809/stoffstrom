<?php

namespace App\Support;

/**
 * Interne Kunden- und Baustellennummern aus der Warenwirtschaft.
 * Gespeichert OHNE "#", angezeigt immer MIT "#" (z. B. #100850).
 */
class WawiNumber
{
    /** Eingabe säubern: " #100850 " -> "100850", leer -> null */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        $value = ltrim($value, '#');
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /** Für die Anzeige: "100850" -> "#100850" */
    public static function display(?string $number): ?string
    {
        return $number === null || $number === '' ? null : '#'.$number;
    }
}
