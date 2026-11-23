<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use BackedEnum;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Änderungsprotokoll (Kap. 5.9): Jede Änderung wird mit Benutzer, Zeit,
 * Feld, altem und neuem Wert gespeichert – lesbar aufbereitet.
 *
 * Ein Modell gibt dafür an:
 *  - auditLabels():    Feldname => deutsche Bezeichnung (nur diese Felder werden protokolliert)
 *  - auditRelations(): Feldname => [Modellklasse, Methode/Feld für die Anzeige] für *_id-Felder
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => $model->writeAudit('created'));
        static::updated(function ($model) {
            $changes = [];
            $labels = $model->auditLabels();
            foreach (array_keys($model->getChanges()) as $field) {
                if (! isset($labels[$field])) {
                    continue;
                }
                $old = $model->formatAuditValue($field, $model->getRawOriginal($field));
                $new = $model->formatAuditValue($field, $model->getAttributes()[$field] ?? null);
                if ($old !== $new) {
                    $changes[$field] = [$labels[$field], $old, $new];
                }
            }
            if ($changes) {
                $model->writeAudit('updated', $changes);
            }
        });
        static::deleted(fn ($model) => $model->writeAudit('deleted'));
        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => $model->writeAudit('restored'));
        }
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->orderByDesc('created_at')->orderByDesc('id');
    }

    /** @return array<string, string> */
    abstract public function auditLabels(): array;

    /** @return array<string, array{0: class-string, 1: string}> */
    public function auditRelations(): array
    {
        return [];
    }

    protected function writeAudit(string $event, ?array $changes = null): void
    {
        if (! AuditLog::$enabled) {
            return;
        }

        AuditLog::create([
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'user_id' => auth()->id(),
            'event' => $event,
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }

    /** Rohwert lesbar machen: Datum TT.MM.JJJJ, ja/nein, Namen statt IDs, Status-Bezeichnung */
    public function formatAuditValue(string $field, mixed $raw): string
    {
        if ($raw === null || $raw === '') {
            return '–';
        }

        $relations = $this->auditRelations();
        if (isset($relations[$field])) {
            [$class, $display] = $relations[$field];
            $query = $class::query();
            if (method_exists($class, 'bootSoftDeletes')) {
                $query->withTrashed();
            }
            $related = $query->find($raw);
            if (! $related) {
                return '(gelöscht)';
            }

            return (string) (method_exists($related, $display) ? $related->{$display}() : $related->{$display});
        }

        $cast = $this->getCasts()[$field] ?? null;
        if ($cast === 'boolean') {
            return $raw ? 'ja' : 'nein';
        }
        if ($cast === 'date') {
            return Carbon::parse($raw)->format('d.m.Y');
        }
        if ($cast === 'datetime') {
            return Carbon::parse($raw)->format('d.m.Y H:i');
        }
        if (is_string($cast) && str_starts_with($cast, 'decimal')) {
            return rtrim(rtrim(number_format((float) $raw, 2, ',', '.'), '0'), ',');
        }
        if (is_string($cast) && enum_exists($cast) && is_subclass_of($cast, BackedEnum::class)) {
            $case = $cast::tryFrom($raw);

            return $case && method_exists($case, 'label') ? $case->label() : (string) $raw;
        }

        return Str::limit((string) $raw, 300);
    }
}
