<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Abrollcontainer (Version 1: nur Nummer + Größe) */
#[Fillable(['number', 'size_m3', 'notes', 'is_active'])]
class Container extends Model
{
    use Auditable;

    public function auditLabels(): array
    {
        return ['number' => 'Nummer', 'size_m3' => 'Größe m³', 'notes' => 'Notiz', 'is_active' => 'Aktiv'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'size_m3' => 'integer'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        // Nummern wie "07", "12", "23" sinnvoll sortieren
        return $query->orderByRaw('LENGTH(number)')->orderBy('number');
    }

    /** z. B. "Container 07 (20 m³)" */
    public function label(): string
    {
        return 'Container '.$this->number.($this->size_m3 ? " ({$this->size_m3} m³)" : '');
    }
}
