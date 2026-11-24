<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Belegung eines Containers. charge_id leer = "Charge unbekannt – Büro ordnet zu".
 * Laufend, solange ended_at leer ist.
 */
#[Fillable(['charge_id', 'location', 'started_at', 'started_by', 'ended_at', 'ended_by'])]
class ContainerOccupancy extends Model
{
    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ContainerPhoto::class)->orderBy('created_at');
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function isOpen(): bool
    {
        return $this->ended_at === null;
    }
}
