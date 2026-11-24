<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ein Lagerort einer Charge */
#[Fillable(['type', 'container_id', 'collection_heap_id', 'description'])]
class ChargeLocation extends Model
{
    protected function casts(): array
    {
        return ['type' => LocationType::class];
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
