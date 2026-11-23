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

    /** Für Auswahllisten: häufig genutzte zuerst (Kap. 5.6), dann nach Schlüssel */
    public static function forSelect()
    {
        return static::withCount('charges')->orderByDesc('charges_count')->orderByDesc('usage_count')->orderBy('code')->get();
    }

    /** z. B. "17 06 05*" */
    public function displayCode(): string
    {
        return $this->code.($this->is_hazardous ? '*' : '');
    }
}
