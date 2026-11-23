<?php

namespace App\Enums;

/**
 * Art eines Lagerorts (Kap. 5.5). In Version 1 ohne Sammelhaufwerk (kommt in Stufe 2).
 */
enum LocationType: string
{
    case Site = 'site';
    case Area = 'area';
    case Container = 'container';
    // case Heap = 'heap';  // Sammelhaufwerk, Stufe 2

    public function label(): string
    {
        return match ($this) {
            self::Site => 'Baustelle extern',
            self::Area => 'Fläche / Sonstiges',
            self::Container => 'Container',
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
