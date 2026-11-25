<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Ein Eintrag im Änderungsprotokoll */
#[Fillable(['auditable_type', 'auditable_id', 'user_id', 'event', 'changes', 'created_at'])]
class AuditLog extends Model
{
    public $timestamps = false;

    /** Zum Abschalten des Protokolls, z. B. beim Einspielen von Demodaten */
    public static bool $enabled = true;

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            'created' => 'angelegt',
            'updated' => 'geändert',
            'deleted' => 'in den Papierkorb gelegt',
            'restored' => 'aus dem Papierkorb wiederhergestellt',
            'event_deleted' => 'Verlaufseintrag gelöscht',
            default => $this->event,
        };
    }
}
