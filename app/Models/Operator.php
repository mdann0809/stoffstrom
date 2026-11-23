<?php

namespace App\Models;

use App\Models\Concerns\HasAddress;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Betreiber einer oder mehrerer Entsorgungsstellen */
#[Fillable(['name', 'street', 'zip', 'city', 'contact_name', 'phone', 'email', 'notes'])]
class Operator extends Model
{
    use HasAddress, SoftDeletes;

    public function disposalSites(): HasMany
    {
        return $this->hasMany(DisposalSite::class)->orderBy('name');
    }
}
