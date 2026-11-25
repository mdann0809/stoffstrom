<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * AVV-Abfallschlüssel (Abfallverzeichnis-Verordnung).
 * Die Liste wird NICHT selbst erzeugt, sondern aus der amtlichen Anlage übernommen
 * (Quelle wird beim Einspielen dokumentiert). Gefährliche Abfälle: is_hazardous (* in der AVV).
 */
#[Fillable(['code', 'description', 'is_hazardous', 'usage_count'])]
class WasteCode extends Model
{
    protected function casts(): array
    {
        return ['is_hazardous' => 'boolean', 'usage_count' => 'integer'];
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    /** So oft hervorgehoben oben in der Auswahl (Mike, 25.11.2026) */
    public const TOP_COUNT = 5;

    /**
     * Für Auswahllisten: die 5 meistverwendeten oben (hervorgehoben, Mike 25.11.2026),
     * danach alle übrigen nach Schlüssel. Gezählt werden die Chargen mit diesem Schlüssel.
     *
     * @return array{top: \Illuminate\Support\Collection, rest: \Illuminate\Support\Collection}
     */
    public static function forSelectGrouped(): array
    {
        $all = static::withCount('charges')->orderBy('code')->get();
        $top = $all->filter(fn (self $c) => $c->timesUsed() > 0)
            ->sortBy([fn ($a, $b) => $b->timesUsed() <=> $a->timesUsed(), ['code', 'asc']])
            ->take(self::TOP_COUNT)
            ->values();

        return ['top' => $top, 'rest' => $all->diff($top)->values()];
    }

    /** Für Auswahllisten: häufig genutzte zuerst (Kap. 5.6), dann nach Schlüssel */
    public static function forSelect()
    {
        $grouped = static::forSelectGrouped();

        return $grouped['top']->concat($grouped['rest']);
    }

    public function timesUsed(): int
    {
        return (int) ($this->charges_count ?? $this->charges()->count()) + (int) $this->usage_count;
    }

    /** z. B. "17 06 05*" */
    public function displayCode(): string
    {
        return $this->code.($this->is_hazardous ? '*' : '');
    }
}
