<?php

namespace App\Enums;

/**
 * Dokument-Kategorien (Kap. 4.3) – in der zeitlichen Reihenfolge des Vorgangs (Mike, 24.11.2026).
 * Die Reihenfolge der Fälle hier bestimmt die Reihenfolge in Checkliste, Liste und Auswahl.
 * Das Probenahmeprotokoll ist immer Teil der Deklaration – kein eigenes Dokument (Mike, 24.11.2026).
 */
enum DocumentCategory: string
{
    case Analysis = 'analysis';
    /** Nur wenn wir die Beprobung selbst veranlassen; nie Pflicht, ohne Einfluss auf den Status (Mike, 03.12.2026) */
    case AnalysisCost = 'analysis_cost';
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
    /** Wird von der App erzeugt (Abschlussbericht), nicht hochgeladen */
    case FinalReport = 'final_report';

    public function label(): string
    {
        return match ($this) {
            self::Analysis => 'Deklaration / Analytik',
            self::AnalysisCost => 'Kosten Deklaration / Analytik',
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
            self::FinalReport => 'Abschlussbericht',
        };
    }

    /**
     * Auf welchen Status die Charge nach dem Hochladen rücken kann (Mike, 25.11.2026).
     * Nur ein Vorschlag mit Häkchen, nie automatisch. Entsorgungsnachweis legt nur den
     * Entsorgungsweg fest – entsorgt wird erst später, daher keine Änderung.
     */
    public function statusAfterUpload(): ?ChargeStatus
    {
        return match ($this) {
            self::Analysis => ChargeStatus::Declaration,
            self::Request => ChargeStatus::Request,
            self::DisposerOffer => ChargeStatus::DisposerOffer,
            self::Offer => ChargeStatus::Offered,
            self::Order => ChargeStatus::Ordered,
            self::Ve => ChargeStatus::Released,
            self::Invoice => ChargeStatus::Invoiced,
            default => null,
        };
    }

    /** Position in der Reihenfolge (zum Sortieren) */
    public function position(): int
    {
        return array_search($this, self::cases(), true);
    }

    /** @return self[] Kategorien, die man beim Hochladen wählen kann (ohne Abschlussbericht) */
    public static function uploadable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $c) => $c !== self::FinalReport));
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::uploadable() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }
}
