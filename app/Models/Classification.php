<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Einstufung (z. B. Z0, Z1.1, DK I) mit Rangfolge.
 * Kleinerer Rang = besseres Material. Abgestimmt mit Mike am 23.11.2026:
 * Z0 < Z1.1 < Z1.2 < Z2 < DK 0 < DK I < DK II < DK III
 */
#[Fillable(['name', 'rank', 'is_active'])]
class Classification extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'rank' => 'integer'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('rank')->orderBy('name');
    }

    /** Liegt diese Einstufung über der erlaubten (schlechter)? */
    public function isAbove(?Classification $max): bool
    {
        return $max !== null && $this->rank > $max->rank;
    }
}
