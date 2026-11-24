<?php

namespace App\Enums;

/**
 * Dokument-Kategorien (Kap. 4.3) – in der zeitlichen Reihenfolge des Vorgangs (Mike, 24.11.2026).
 * Die Reihenfolge der Fälle hier bestimmt die Reihenfolge in Checkliste, Liste und Auswahl.
 */
enum DocumentCategory: string
{
    case SamplingReport = 'sampling_report';
    case Analysis = 'analysis';
    case Characterization = 'characterization';
    case Request = 'request';
    case DisposerOffer = 'disposer_offer';
    case Offer = 'offer';
    case Order = 'order';
    case Ve = 've';
    case DisposalProof = 'disposal_proof';
    case Invoice = 'invoice';
    case Photo = 'photo';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SamplingReport => 'Probenahmeprotokoll',
            self::Analysis => 'Deklaration / Analytik',
            self::Characterization => 'Grundlegende Charakterisierung',
            self::Request => 'Anfrage (an Entsorger)',
            self::DisposerOffer => 'Angebot Entsorger',
            self::Offer => 'Angebot an Kunde',
            self::Order => 'Auftrag / Unterlagen',
            self::Ve => 'VE (Verantwortliche Erklärung)',
            self::DisposalProof => 'Entsorgungsnachweis',
            self::Invoice => 'Rechnung',
            self::Photo => 'Foto',
            self::Other => 'Sonstiges',
        };
    }

    /** Position in der Reihenfolge (zum Sortieren) */
    public function position(): int
    {
        return array_search($this, self::cases(), true);
    }

    /** Entfällt bei Z0 "grüne Wiese" (keine Probenahme, keine Deklaration) */
    public function skippedForGreenfield(): bool
    {
        return $this === self::SamplingReport || $this === self::Analysis;
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }
}
