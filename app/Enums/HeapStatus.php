<?php

namespace App\Enums;

/**
 * Status eines Sammelhaufwerks (Kap. 5.7):
 * In Befüllung → Zur Beprobung → Beprobung erfolgt → Freigegeben zur Verfüllung
 * oder Annahme verweigert.
 */
enum HeapStatus: string
{
    case Filling = 'filling';
    case ToSample = 'to_sample';
    case Sampled = 'sampled';
    case Released = 'released';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Filling => 'In Befüllung',
            self::ToSample => 'Zur Beprobung',
            self::Sampled => 'Beprobung erfolgt',
            self::Released => 'Freigegeben zur Verfüllung',
            self::Rejected => 'Annahme verweigert',
        };
    }

    /** [Hintergrund, Schrift] wie im Entwurf */
    public function colors(): array
    {
        return match ($this) {
            self::Filling => ['#fff1dc', '#7a4a00'],
            self::ToSample => ['#e3f0f7', '#00496d'],
            self::Sampled => ['#efe9fb', '#4b2d8a'],
            self::Released => ['#dff3ee', '#0b5e4a'],
            self::Rejected => ['#fde8e8', '#8a1c1c'],
        };
    }

    /** Normaler Ablauf für die Statusleiste (ohne "Annahme verweigert") */
    public static function flow(): array
    {
        return [self::Filling, self::ToSample, self::Sampled, self::Released];
    }

    public function step(): int
    {
        return $this === self::Rejected ? 3 : array_search($this, self::flow(), true);
    }

    /** Abgeschlossen: freigegeben oder abgelehnt */
    public function isFinal(): bool
    {
        return $this === self::Released || $this === self::Rejected;
    }
}
