<?php

namespace App\Enums;

/**
 * Status einer Charge (Arbeitsanweisung Kap. 5.1):
 * Anfrage → Angebot erstellt → Beauftragt → Freigegeben → Angekündigt → Läuft → Entsorgt → Abgeschlossen
 * Dazu "Nicht beauftragt" (Archiv für Angebote ohne Auftrag, jederzeit reaktivierbar).
 */
enum ChargeStatus: string
{
    case Request = 'request';
    case Offered = 'offered';
    case Ordered = 'ordered';
    case Released = 'released';
    case Announced = 'announced';
    case Running = 'running';
    case Disposed = 'disposed';
    case Completed = 'completed';
    case NotOrdered = 'not_ordered';

    public function label(): string
    {
        return match ($this) {
            self::Request => 'Anfrage',
            self::Offered => 'Angebot erstellt',
            self::Ordered => 'Beauftragt',
            self::Released => 'Freigegeben',
            self::Announced => 'Angekündigt',
            self::Running => 'Läuft',
            self::Disposed => 'Entsorgt',
            self::Completed => 'Abgeschlossen',
            self::NotOrdered => 'Nicht beauftragt',
        };
    }

    /** Farben des Status-Etiketts [Hintergrund, Schrift] wie im Entwurf */
    public function colors(): array
    {
        return match ($this) {
            self::Request => ['#eef1f4', '#3d4b58'],
            self::Offered => ['#efe9fb', '#4b2d8a'],
            self::Ordered => ['#e3f0f7', '#00496d'],
            self::Released => ['#dff3ee', '#0b5e4a'],
            self::Announced => ['#fff1dc', '#7a4a00'],
            self::Running => ['#0075ae', '#ffffff'],
            self::Disposed => ['#d3ecd6', '#174a1e'],
            self::Completed => ['#eef1f4', '#1f5d27'],
            self::NotOrdered => ['#e4e7ea', '#3d4b58'],
        };
    }

    /** Der normale Ablauf (ohne "Nicht beauftragt") für die Statusleiste */
    public static function flow(): array
    {
        return [
            self::Request, self::Offered, self::Ordered, self::Released,
            self::Announced, self::Running, self::Disposed, self::Completed,
        ];
    }

    /** Position im Ablauf (0 = Anfrage), null bei "Nicht beauftragt" */
    public function step(): ?int
    {
        $index = array_search($this, self::flow(), true);

        return $index === false ? null : $index;
    }

    /**
     * Für diesen Status müssen die Freigabe-Bedingungen erfüllt sein (Kap. 5.2):
     * "Freigegeben" und alle späteren Status.
     */
    public function needsRelease(): bool
    {
        return $this->step() !== null && $this->step() >= self::Released->step();
    }

    /** Archiv: abgeschlossen oder nicht beauftragt */
    public function isArchived(): bool
    {
        return $this === self::Completed || $this === self::NotOrdered;
    }

    /**
     * Belegt diese Charge noch Container? (für die Warnung "Container hängt an anderer offener Charge")
     * Nach "Entsorgt" sind die Container wieder frei.
     */
    public function occupiesContainers(): bool
    {
        return ! in_array($this, [self::Disposed, self::Completed, self::NotOrdered], true);
    }

    /** Statusfilter der Startseite (Kap. 6.1): Schlüssel => [Bezeichnung, Status-Liste oder null = alle] */
    public static function filters(): array
    {
        return [
            'offen' => ['Offen', array_values(array_filter(self::cases(), fn ($s) => ! $s->isArchived()))],
            'angebot' => ['Anfrage / Angebot', [self::Request, self::Offered]],
            'lauf' => ['Freigegeben / laufend', [self::Released, self::Announced, self::Running, self::Disposed]],
            'archiv' => ['Archiv', [self::Completed, self::NotOrdered]],
            'alle' => ['Alle', null],
        ];
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
