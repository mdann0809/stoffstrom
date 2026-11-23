<?php

namespace App\Enums;

/**
 * Wie wird Transport/Entsorgung ausgeführt? Wichtig für die Fahrer (steht auf dem Steckbrief).
 * Kein Preis – nur die Art der Abrechnung.
 */
enum ExecutionType: string
{
    case Regie = 'regie';
    case Leistung = 'leistung';
    case Festpreis = 'festpreis';

    public function label(): string
    {
        return match ($this) {
            self::Regie => 'auf Regie',
            self::Leistung => 'auf Leistung',
            self::Festpreis => 'Festpreis',
        };
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }
}
