<?php

namespace App\Models;

use App\Enums\LocationType;
use App\Support\GeoPoint;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ein Lagerort einer Charge */
#[Fillable(['type', 'container_id', 'collection_heap_id', 'description', 'latitude', 'longitude'])]
class ChargeLocation extends Model
{
    protected function casts(): array
    {
        return ['type' => LocationType::class, 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    /** Lagerorte, bei denen man Text und Standort (GPS / Google Maps) eintragen kann (Mike, 10.12.2026) */
    public function hasOwnPosition(): bool
    {
        return in_array($this->type, [LocationType::Site, LocationType::Area], true);
    }

    /**
     * Standort dieses Lagerorts: eigener GPS-Punkt, beim Sammelhaufwerk der des Haufwerks.
     *
     * @return array{0: string, 1: string}|null
     */
    public function position(): ?array
    {
        if ($this->type === LocationType::Heap) {
            return $this->heap?->latitude !== null ? [$this->heap->latitude, $this->heap->longitude] : null;
        }

        return $this->latitude !== null ? [$this->latitude, $this->longitude] : null;
    }

    public function mapUrl(): ?string
    {
        return ($p = $this->position()) ? GeoPoint::mapUrl(...$p) : null;
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    public function heap(): BelongsTo
    {
        return $this->belongsTo(CollectionHeap::class, 'collection_heap_id')->withTrashed();
    }

    /** z. B. "Container 07 (20 m³)", "Sammelhaufwerk 2026-04" oder "Baustelle extern · Kirchfeld" */
    public function label(): string
    {
        $suffix = $this->description ? ' · '.$this->description : '';

        if ($this->type === LocationType::Container && $this->container) {
            return $this->container->label().$suffix;
        }
        if ($this->type === LocationType::Heap && $this->heap) {
            return $this->heap->label().$suffix;
        }

        return $this->type->label().$suffix;
    }
}
