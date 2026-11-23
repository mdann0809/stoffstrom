<?php

namespace App\Enums;

/**
 * Dokument-Kategorien (Kap. 4.3).
 */
enum DocumentCategory: string
{
    case Analysis = 'analysis';
    case Characterization = 'characterization';
    case Ve = 've';
    case DisposalProof = 'disposal_proof';
    case Order = 'order';
    case Offer = 'offer';
    case Photo = 'photo';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Analysis => 'Deklaration / Analytik',
            self::Characterization => 'Grundlegende Charakterisierung',
            self::Ve => 'VE (Verantwortliche Erklärung)',
            self::DisposalProof => 'Entsorgungsnachweis',
            self::Order => 'Auftrag / Unterlagen',
            self::Offer => 'Angebot',
            self::Photo => 'Foto',
            self::Other => 'Sonstiges',
        };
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
