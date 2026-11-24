<?php

namespace App\Models;

use App\Enums\ContainerStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Abrollcontainer (Kap. 6.4). Status: Frei · Beim Kunden · Belegt.
 * Die Belegungen stehen in ContainerOccupancy; Ablauf und Regeln in App\Services\ContainerService.
 */
#[Fillable(['number', 'size_m3', 'notes', 'is_active'])]
class Container extends Model
{
    use Auditable;

    protected $attributes = ['status' => 'free'];

    public function auditLabels(): array
    {
        return [
            'number' => 'Nummer', 'size_m3' => 'Größe m³', 'notes' => 'Notiz', 'is_active' => 'Aktiv',
            'status' => 'Status', 'location' => 'Standort', 'status_note' => 'Fahrer-Notiz',
        ];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'size_m3' => 'integer',
            'status' => ContainerStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'notes_updated_at' => 'datetime',
        ];
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(ContainerOccupancy::class)->orderByDesc('started_at');
    }

    /** Die laufende Belegung (oder keine) */
    public function currentOccupancy(): HasOne
    {
        return $this->hasOne(ContainerOccupancy::class)->whereNull('ended_at')->latestOfMany('started_at');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ContainerPhoto::class)->orderBy('created_at');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ContainerEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function notesUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notes_updated_by');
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

    /** Verlaufseintrag mit Benutzer und Zeit */
    public function logEvent(string $type, string $text, ?int $chargeId = null): ContainerEvent
    {
        return $this->events()->create([
            'user_id' => auth()->id(),
            'charge_id' => $chargeId,
            'type' => $type,
            'text' => $text,
            'occurred_at' => now(),
        ]);
    }

    /** Link zu Karten-App, wenn ein GPS-Standort gespeichert ist */
    public function mapUrl(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.$this->latitude.','.$this->longitude;
    }
}
