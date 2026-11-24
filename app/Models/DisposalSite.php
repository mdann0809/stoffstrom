<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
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
 * - is_own: eigene Grube / eigenes Lager – bei Z0 und Z1.1 sind immer wir der Entsorger (Mike, 24.11.2026)
 */
#[Fillable([
    'operator_id', 'name', 'type', 'street', 'zip', 'city', 'max_classification_id',
    'is_own', 'requires_ve', 'requires_analysis', 'unit_tonnes', 'unit_cubic_meters', 'notes',
])]
class DisposalSite extends Model
{
    use Auditable, HasAddress, SoftDeletes;

    public function auditLabels(): array
    {
        return [
            'operator_id' => 'Betreiber', 'name' => 'Name', 'type' => 'Typ', 'street' => 'Straße', 'zip' => 'PLZ',
            'city' => 'Ort', 'max_classification_id' => 'Annahme bis', 'is_own' => 'Eigene Grube / eigenes Lager', 'requires_ve' => 'VE erforderlich',
            'requires_analysis' => 'Analytik erforderlich', 'unit_tonnes' => 'Einheit t', 'unit_cubic_meters' => 'Einheit m³',
            'notes' => 'Notizen',
        ];
    }

    public function auditRelations(): array
    {
        return [
            'operator_id' => [Operator::class, 'name'],
            'max_classification_id' => [Classification::class, 'name'],
        ];
    }

    protected function casts(): array
    {
        return [
            'is_own' => 'boolean',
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
