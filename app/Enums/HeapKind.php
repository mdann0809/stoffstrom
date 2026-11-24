<?php

namespace App\Enums;

/**
 * Art eines Sammelhaufwerks (Kap. 5.7):
 * (a) Kleinanlieferungen sammeln (bis ca. 500–1.000 t), um Analysekosten zu sparen
 * (b) Einzelcharge einer Baustelle, die dort nicht beprobt werden konnte
 */
enum HeapKind: string
{
    case SmallDeliveries = 'small_deliveries';
    case SingleCharge = 'single_charge';

    public function label(): string
    {
        return match ($this) {
            self::SmallDeliveries => 'Sammelhaufwerk · Kleinanlieferungen',
            self::SingleCharge => 'Einzelcharge von Baustelle · separate Fläche',
        };
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $kind) {
            $options[$kind->value] = $kind->label();
        }

        return $options;
    }
}
