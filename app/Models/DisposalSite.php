<?php

namespace App\Models;

use App\Models\Concerns\HasAddress;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Entsorgungsstelle (Grube, Deponie, Aufbereitung ...).
 * Die Felder hier steuern die Freigabe-Regeln der Chargen (Kap. 5.2):
 * - requires_ve:       an der Charge muss eine VE hängen
 * - requires_analysis: an der Charge muss Deklaration/Analytik hängen
 *                      (Ausnahme: Charge ist einem Sammelhaufwerk zugeordnet)
 * - max_classification: höhere Einstufung der Charge -> Warnung (Kap. 5.4)
 * - unit_tonnes / unit_cubic_meters: erlaubte Mengeneinheiten
 */
#[Fillable([
    'operator_id', 'name', 'type', 'street', 'zip', 'city', 'max_classification_id',
    'requires_ve', 'requires_analysis', 'unit_tonnes', 'unit_cubic_meters', 'notes',
])]
class DisposalSite extends Model
{
    use HasAddress, SoftDeletes;

    protected function casts(): array
    {
        return [
            'requires_ve' => 'boolean',
            'requires_analysis' => 'boolean',
            'unit_tonnes' => 'boolean',
            'unit_cubic_meters' => 'boolean',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function maxClassification(): BelongsTo
    {
        return $this->belongsTo(Classification::class, 'max_classification_id');
    }

    /** Erlaubte Einheiten, z. B. ['t'] oder ['t', 'm³'] */
    public function allowedUnits(): array
    {
        return array_values(array_filter([
            $this->unit_tonnes ? 't' : null,
            $this->unit_cubic_meters ? 'm³' : null,
        ]));
    }

    /** Erlaubte Einheiten für die Anzeige, z. B. "t, m³" oder "nur t" */
    public function unitsLabel(): string
    {
        $units = $this->allowedUnits();

        return count($units) === 1 ? 'nur '.$units[0] : implode(', ', $units);
    }
}
