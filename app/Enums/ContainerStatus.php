<?php

namespace App\Enums;

/**
 * Containerstatus (Kap. 6.4): nur Frei · Beim Kunden (leer gestellt) · Belegt. Kein weiterer Status.
 */
enum ContainerStatus: string
{
    case Free = 'free';
    case AtCustomer = 'at_customer';
    case Occupied = 'occupied';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Frei',
            self::AtCustomer => 'Beim Kunden',
            self::Occupied => 'Belegt',
        };
    }

    /** [Hintergrund, Schrift] wie im Entwurf */
    public function colors(): array
    {
        return match ($this) {
            self::Free => ['#e2f2e3', '#1f5d27'],
            self::AtCustomer => ['#fff1dc', '#7a4a00'],
            self::Occupied => ['#e3f0f7', '#00496d'],
        };
    }

    /** Filter der Übersicht: Schlüssel in der Adresse => Status */
    public static function filters(): array
    {
        return ['belegt' => self::Occupied, 'frei' => self::Free, 'kunde' => self::AtCustomer];
    }
}
