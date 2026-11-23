<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAddress;
use App\Support\WawiNumber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Baustelle eines Kunden */
#[Fillable(['customer_id', 'number', 'name', 'street', 'zip', 'city', 'notes'])]
class ConstructionSite extends Model
{
    use Auditable, HasAddress, SoftDeletes;

    public function auditLabels(): array
    {
        return [
            'customer_id' => 'Kunde', 'number' => 'Baustellennummer', 'name' => 'Bezeichnung',
            'street' => 'Straße', 'zip' => 'PLZ', 'city' => 'Ort', 'notes' => 'Notizen',
        ];
    }

    public function auditRelations(): array
    {
        return ['customer_id' => [Customer::class, 'name']];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class)->latest();
    }

    /** Anzeige: immer ERST die Bezeichnung, DANN die Nummer, z. B. "Baugebiet Kirchfeld #15957" (Vorgabe Mike) */
    public function nameWithNumber(): string
    {
        return trim($this->name.' '.($this->displayNumber() ?? ''));
    }

    /** "#15957", bei internen Vorgängen ohne Nummer "intern", sonst null */
    public function displayNumber(): ?string
    {
        if (! $this->number && $this->customer?->is_internal) {
            return 'intern';
        }

        return WawiNumber::display($this->number);
    }

    /** Suche nach Bezeichnung, Ort, #Baustellennummer, Kundenname oder #Kundennummer */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $number = WawiNumber::normalize($term);

        return $query->where(function (Builder $q) use ($term, $number) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%")
                ->orWhere('number', 'like', "%{$number}%")
                ->orWhereHas('customer', fn (Builder $c) => $c->search($term));
        });
    }
}
