<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Ansprechpartner eines Kunden */
#[Fillable(['name', 'function', 'phone', 'email'])]
class Contact extends Model
{
    use SoftDeletes;

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** z. B. "Hr. Maier (Bauleiter)" */
    public function label(): string
    {
        return $this->function ? "{$this->name} ({$this->function})" : $this->name;
    }

    /** z. B. "Hr. Maier (Bauleiter) · 0170 1234567" */
    public function labelWithPhone(): string
    {
        return $this->label().($this->phone ? ' · '.$this->phone : '');
    }
}
