<?php

namespace App\Models;

use App\Enums\HeapKind;
use App\Enums\HeapStatus;
use App\Enums\LocationType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Sammelhaufwerk in Grube Linden (Kap. 5.7).
 * Einzelne Kleinanlieferungen werden NICHT erfasst (laufen über die WaWi) – hier nur das Haufwerk selbst.
 * Chargen werden über den Lagerort "Sammelhaufwerk" zugeordnet; dann brauchen sie keine eigene Analytik.
 */
#[Fillable([
    'kind', 'area', 'latitude', 'longitude', 'quantity', 'quantity_as_of', 'started_on', 'sampling_by', 'sampling_date',
    'result_classification_id', 'result_notes', 'charge_id', 'notes',
])]
class CollectionHeap extends Model
{
    use Auditable, SoftDeletes;

    /** Zielmenge für Kleinanlieferungen (Füllstandsbalken): ca. 500–1.000 t */
    public const TARGET_MIN_T = 500;

    public const TARGET_MAX_T = 1000;

    protected $attributes = ['status' => 'filling'];

    protected function casts(): array
    {
        return [
            'kind' => HeapKind::class,
            'status' => HeapStatus::class,
            'quantity' => 'decimal:2',
            'quantity_as_of' => 'date',
            'started_on' => 'date',
            'closed_on' => 'date',
            'sampling_date' => 'date',
            'is_demo' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /** Link zu Google Maps, wenn ein Standort gespeichert ist (Mike, 10.12.2026) */
    public function mapUrl(): ?string
    {
        return \App\Support\GeoPoint::mapUrl($this->latitude, $this->longitude);
    }

    public function auditLabels(): array
    {
        return [
            'status' => 'Status', 'kind' => 'Art', 'area' => 'Lagerfläche', 'latitude' => 'Standort Breite', 'longitude' => 'Standort Länge', 'quantity' => 'Menge (t)',
            'quantity_as_of' => 'Menge Stand', 'started_on' => 'Startdatum', 'closed_on' => 'Abgeschlossen am',
            'sampling_by' => 'Probenahme Gutachter/Labor', 'sampling_date' => 'Probenahme Datum',
            'result_classification_id' => 'Ergebnis Einstufung', 'result_notes' => 'Ergebnis Bemerkung',
            'charge_id' => 'Verknüpfte Charge', 'follow_up_charge_id' => 'Folge-Charge', 'notes' => 'Notizen',
        ];
    }

    public function auditRelations(): array
    {
        return [
            'result_classification_id' => [Classification::class, 'name'],
            'charge_id' => [Charge::class, 'number'],
            'follow_up_charge_id' => [Charge::class, 'number'],
        ];
    }

    // ---------- Beziehungen ----------

    /** Art b: die Charge der Baustelle */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function followUpCharge(): BelongsTo
    {
        return $this->belongsTo(Charge::class, 'follow_up_charge_id');
    }

    public function resultClassification(): BelongsTo
    {
        return $this->belongsTo(Classification::class, 'result_classification_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CollectionHeapDocument::class)->orderBy('created_at');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ChargeLocation::class)->where('type', LocationType::Heap->value);
    }

    /** Alle Chargen, die diesem Haufwerk als Lagerort zugeordnet sind */
    public function assignedCharges()
    {
        return Charge::whereHas('locations', fn ($q) => $q->where('collection_heap_id', $this->id))->orderBy('number');
    }

    // ---------- Anzeige ----------

    /** Vorsatz vor jeder Haufwerk-Nummer (Mike, 24.11.2026) */
    public const PREFIX = 'S-HW-';

    /** Gespeichert wird nur die Nummer (z. B. 2026-01), angezeigt immer mit Vorsatz: S-HW-2026-01 */
    public function code(): string
    {
        return self::PREFIX.$this->number;
    }

    public function label(): string
    {
        return 'Sammelhaufwerk '.$this->code();
    }

    /** Von Hand eingegebene Nummer bereinigen: Leerraum weg, ein mitgetipptes "S-HW-" weg */
    public static function cleanNumber(?string $input): string
    {
        $number = trim((string) $input);

        return trim((string) preg_replace('/^S-?HW-?\s*/i', '', $number));
    }

    public function quantityLabel(): string
    {
        if ($this->quantity === null) {
            return '–';
        }

        $prefix = $this->kind === HeapKind::SmallDeliveries ? 'ca. ' : '';

        return $prefix.rtrim(rtrim(number_format((float) $this->quantity, 2, ',', '.'), '0'), ',').' t';
    }

    /** Füllstand in Prozent bezogen auf ca. 1.000 t (nur Kleinanlieferungen) */
    public function fillPercent(): int
    {
        return (int) min(100, round((float) $this->quantity / self::TARGET_MAX_T * 100));
    }

    /** Liegt das Ergebnis über der Annahmegrenze der Grube Linden? (nur Warnung, Kap. 5.4) */
    public function resultTooHigh(): bool
    {
        $max = self::disposalSite()?->maxClassification;

        return $this->resultClassification !== null && $this->resultClassification->isAbove($max);
    }

    /** Die Grube der Sammelhaufwerke: eigene Grube mit Analytik-Pflicht (Grube Linden) */
    public static function disposalSite(): ?DisposalSite
    {
        return DisposalSite::with('maxClassification')
            ->where('is_own', true)->where('requires_analysis', true)->orderBy('id')->first();
    }

    // ---------- Nummer ----------

    /** Nächste Nummer im Jahr: JJJJ-NN, fortlaufend (auch gelöschte zählen) */
    public static function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "{$year}-";

        $numbers = static::withTrashed()->where('number', 'like', $prefix.'%')->pluck('number');
        $last = $numbers->map(fn ($n) => (int) substr($n, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 2, '0', STR_PAD_LEFT);
    }

    /** Neues Haufwerk: Nummer von Hand ($number) oder automatisch (leer) */
    public static function createWithNumber(array $attributes, ?string $number = null): self
    {
        return DB::transaction(function () use ($attributes, $number) {
            $heap = new static($attributes);
            $heap->number = $number ?: static::nextNumber();
            $heap->created_by = auth()->id();
            $heap->save();

            return $heap;
        });
    }
}
