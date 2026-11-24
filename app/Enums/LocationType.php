<?php

namespace App\Enums;

/**
 * Art eines Lagerorts (Kap. 5.5). "Sammelhaufwerk" seit Stufe 2:
 * Eine Charge mit Lagerort Sammelhaufwerk braucht keine eigene Analytik (Kap. 5.2).
 */
enum LocationType: string
{
    case Site = 'site';
    case Area = 'area';
    case Container = 'container';
    case Heap = 'heap';

    public function label(): string
    {
        return match ($this) {
            self::Site => 'Baustelle extern',
            self::Area => 'Fläche / Sonstiges',
            self::Container => 'Container',
            self::Heap => 'Sammelhaufwerk (Grube Linden)',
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
