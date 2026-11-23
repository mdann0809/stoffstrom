<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ein Lagerort einer Charge */
#[Fillable(['type', 'container_id', 'description'])]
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

    /** z. B. "Container 07 (20 m³)" oder "Baustelle extern · Kirchfeld" */
    public function label(): string
    {
        if ($this->type === LocationType::Container && $this->container) {
            return $this->container->label().($this->description ? ' · '.$this->description : '');
        }

        return $this->type->label().($this->description ? ' · '.$this->description : '');
    }
}
