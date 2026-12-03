<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Einstufung (z. B. Z0, Z1.1, DK I) mit Rangfolge.
 * Kleinerer Rang = besseres Material. Abgestimmt mit Mike am 23.11.2026:
 * Z0 < Z1.1 < Z1.2 < Z2 < DK 0 < DK I < DK II < DK III
 *
 * Straßenaufbruch hat eine EIGENE Leiter (scale = asphalt, Mike, 03.12.2026). Verglichen wird
 * nur innerhalb derselben Leiter.
 */
#[Fillable(['name', 'rank', 'scale', 'avv_code', 'note', 'is_active'])]
class Classification extends Model
{
    public const SOIL = 'soil';

    public const ASPHALT = 'asphalt';

    public const SCALES = [self::SOIL => 'Boden / Deponie', self::ASPHALT => 'Straßenaufbruch (Asphalt)'];

    /** Neue Einstufungen gehören ohne Angabe zur bisherigen Leiter */
    protected $attributes = ['scale' => self::SOIL];

    /** Straßenaufbruch nach LfU-Merkblatt 3.4/1 (Stand 03/2019), Anhang 1 – PAK in mg/kg */
    private const ASPHALT_LIST = [
        [10, 'Ausbauasphalt PAK ≤ 10', '17 03 02', 'Ausbauasphalt ohne Verunreinigungen: PAK ≤ 10 mg/kg'],
        [20, 'Ausbauasphalt PAK > 10–25', '17 03 02', 'Gering verunreinigter Ausbauasphalt: PAK > 10 bis ≤ 25 mg/kg'],
        [30, 'Pechhaltig PAK > 25 < 1.000', '17 03 02', 'Pechhaltiger Straßenaufbruch: PAK > 25 bis < 1.000 mg/kg und Benzo[a]pyren < 50 mg/kg'],
        [40, 'Pechhaltig gefährlich ≥ 1.000', '17 03 01', 'Gefährlicher pechhaltiger Straßenaufbruch: PAK ≥ 1.000 mg/kg oder Benzo[a]pyren ≥ 50 mg/kg (Empfehlung LfU)'],
    ];

    /** Asphalt-Einstufungen anlegen, falls es noch keine gibt (Migration, alte Backups) */
    public static function ensureAsphalt(): void
    {
        if (static::where('scale', self::ASPHALT)->exists()) {
            return;
        }
        foreach (self::ASPHALT_LIST as [$rank, $name, $avv, $note]) {
            static::updateOrCreate(['name' => $name], [
                'rank' => $rank, 'scale' => self::ASPHALT, 'avv_code' => $avv, 'note' => $note, 'is_active' => true,
            ]);
        }
    }

    public function scopeSoil(Builder $query): Builder
    {
        return $query->where('scale', self::SOIL);
    }

    public function isAsphalt(): bool
    {
        return $this->scale === self::ASPHALT;
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'rank' => 'integer'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('scale')->orderBy('rank')->orderBy('name');
    }

    /** Liegt diese Einstufung über der erlaubten (schlechter)? Nur innerhalb derselben Leiter. */
    public function isAbove(?Classification $max): bool
    {
        return $max !== null && $this->scale === $max->scale && $this->rank > $max->rank;
    }
}
