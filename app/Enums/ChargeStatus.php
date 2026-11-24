<?php

namespace App\Enums;

/**
 * Status einer Charge – in der zeitlichen Reihenfolge des Vorgangs (Mike, 24.11.2026):
 * Anfall → Probenahme → Probenahme erfolgt (Labor erstellt die Werte, bis zu 3 Wochen) → Deklaration → Anfrage Entsorger → Angebot Entsorger → Angebot an Kunde
 * → Beauftragt → Freigegeben → Angekündigt → Läuft → Entsorgt → Abgerechnet → Abgeschlossen
 * Dazu "Nicht beauftragt" (Archiv für Angebote ohne Auftrag, jederzeit reaktivierbar).
 *
 * Welche Schritte entfallen, steht in Charge::stepSkipReason() (grüne Wiese, Z0/Z1.1 = wir sind Entsorger).
 */
enum ChargeStatus: string
{
    case Arising = 'arising';
    case Sampling = 'sampling';
    case Sampled = 'sampled';
    case Declaration = 'declaration';
    case Request = 'request';
    case DisposerOffer = 'disposer_offer';
    case Offered = 'offered';
    case Ordered = 'ordered';
    case Released = 'released';
    case Announced = 'announced';
    case Running = 'running';
    case Disposed = 'disposed';
    case Invoiced = 'invoiced';
    case Completed = 'completed';
    case NotOrdered = 'not_ordered';

    public function label(): string
    {
        return match ($this) {
            self::Arising => 'Anfall',
            self::Sampling => 'Probenahme',
            self::Sampled => 'Probenahme erfolgt',
            self::Declaration => 'Deklaration',
            self::Request => 'Anfrage Entsorger',
            self::DisposerOffer => 'Angebot Entsorger',
            self::Offered => 'Angebot an Kunde',
            self::Ordered => 'Beauftragt',
            self::Released => 'Freigegeben',
            self::Announced => 'Angekündigt',
            self::Running => 'Läuft',
            self::Disposed => 'Entsorgt',
            self::Invoiced => 'Abgerechnet',
            self::Completed => 'Abgeschlossen',
            self::NotOrdered => 'Nicht beauftragt',
        };
    }

    /** Farben des Status-Etiketts [Hintergrund, Schrift] */
    public function colors(): array
    {
        return match ($this) {
            self::Arising => ['#f3f0ea', '#5a4a32'],
            self::Sampling => ['#fdf3e1', '#6b4a10'],
            self::Sampled => ['#fbe9c8', '#5e3d00'],
            self::Declaration => ['#fbece2', '#7a3b12'],
            self::Request => ['#eef1f4', '#3d4b58'],
            self::DisposerOffer => ['#f4effc', '#5b3a94'],
            self::Offered => ['#efe9fb', '#4b2d8a'],
            self::Ordered => ['#e3f0f7', '#00496d'],
            self::Released => ['#dff3ee', '#0b5e4a'],
            self::Announced => ['#fff1dc', '#7a4a00'],
            self::Running => ['#0075ae', '#ffffff'],
            self::Disposed => ['#d3ecd6', '#174a1e'],
            self::Invoiced => ['#e6f2e8', '#2f5d33'],
            self::Completed => ['#eef1f4', '#1f5d27'],
            self::NotOrdered => ['#e4e7ea', '#3d4b58'],
        };
    }

    /** Der normale Ablauf (ohne "Nicht beauftragt") für die Statusleiste */
    public static function flow(): array
    {
        return [
            self::Arising, self::Sampling, self::Sampled, self::Declaration,
            self::Request, self::DisposerOffer, self::Offered, self::Ordered, self::Released,
            self::Announced, self::Running, self::Disposed, self::Invoiced, self::Completed,
        ];
    }

    /** Position im Ablauf (0 = Anfall), null bei "Nicht beauftragt" */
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
        return ! in_array($this, [self::Disposed, self::Invoiced, self::Completed, self::NotOrdered], true);
    }

    /** Statusfilter der Startseite (Kap. 6.1): Schlüssel => [Bezeichnung, Status-Liste oder null = alle] */
    public static function filters(): array
    {
        return [
            'offen' => ['Offen', array_values(array_filter(self::cases(), fn ($s) => ! $s->isArchived()))],
            'vorbereitung' => ['Anfall / Probenahme / Deklaration', [self::Arising, self::Sampling, self::Sampled, self::Declaration]],
            'angebot' => ['Anfrage / Angebot', [self::Request, self::DisposerOffer, self::Offered]],
            'lauf' => ['Beauftragt / laufend', [self::Ordered, self::Released, self::Announced, self::Running]],
            'abrechnung' => ['Entsorgt / abgerechnet', [self::Disposed, self::Invoiced]],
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

    /** Möglicher Stand beim Anlegen einer Charge */
    public static function startOptions(): array
    {
        return [
            self::Arising->value => 'Anfall – Probenahme und Deklaration folgen noch',
            self::Request->value => 'Deklaration liegt schon vor (z. B. vom Kunden mitgeschickt) – weiter mit Anfrage beim Entsorger',
        ];
    }
}
