<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eintrag im Verlauf einer Charge.
 * Typen: status, system, location (jetzt) – note, phone, email, document (ab Schritt 4).
 */
#[Fillable(['user_id', 'type', 'title', 'body', 'data', 'occurred_at'])]
class ChargeEvent extends Model
{
    protected function casts(): array
    {
        return ['data' => 'array', 'occurred_at' => 'datetime'];
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'status' => 'Status',
            'location' => 'Lagerort',
            'note' => 'Notiz',
            'phone' => 'Telefonnotiz',
            'email' => 'E-Mail',
            'whatsapp' => 'WhatsApp',
            'document' => 'Dokument',
            default => 'System',
        };
    }
}
