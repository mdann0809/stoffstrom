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

    /** Selbst geschriebene Einträge, die das Büro wieder löschen darf (Mike, 25.11.2026) */
    public const DELETABLE_TYPES = ['note', 'phone', 'email', 'whatsapp'];

    public function isDeletable(): bool
    {
        return in_array($this->type, self::DELETABLE_TYPES, true);
    }

    /** Lesbarer Inhalt für das Änderungsprotokoll, wenn der Eintrag gelöscht wird */
    public function auditText(): string
    {
        return collect([
            $this->data['partner'] ?? null,
            $this->data['from'] ?? null,
            $this->title,
            $this->body,
        ])->filter(fn ($v) => filled($v))->join(' · ') ?: '–';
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
