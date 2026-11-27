<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAddress;
use App\Support\WawiNumber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['number', 'name', 'street', 'zip', 'city', 'phone', 'email', 'notes', 'is_internal'])]
class Customer extends Model
{
    use Auditable, HasAddress, SoftDeletes;

    public function auditLabels(): array
    {
        return [
            'number' => 'Kundennummer', 'name' => 'Name', 'street' => 'Straße', 'zip' => 'PLZ',
            'city' => 'Ort', 'phone' => 'Telefon', 'email' => 'E-Mail', 'notes' => 'Notizen',
        ];
    }

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderBy('name');
    }

    public function constructionSites(): HasMany
    {
        return $this->hasMany(ConstructionSite::class)->orderBy('name');
    }

    /** Alle Chargen des Kunden (mit und ohne Baustelle) */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class)->latest();
    }

    /** Anzeige: immer ERST der Name, DANN die Nummer, z. B. "Huber Tiefbau GmbH #100850" (Vorgabe Mike) */
    public function nameWithNumber(): string
    {
        return trim($this->name.' '.($this->displayNumber() ?? ''));
    }

    /** "#100850", beim internen Kunden "intern", sonst null */
    public function displayNumber(): ?string
    {
        if ($this->is_internal && ! $this->number) {
            return 'intern';
        }

        return WawiNumber::display($this->number);
    }

    /** Suche nach Name, Ort oder #Nummer (mit oder ohne #) */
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
                ->orWhere('number', 'like', "%{$number}%");
        });
    }
}
