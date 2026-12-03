<?php

namespace App\Services;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\DisposalSite;
use App\Models\WasteCode;

/**
 * Fachregeln für Chargen (Arbeitsanweisung Kap. 5).
 * Alle Regeln sind hier an einer Stelle, damit sie leicht zu finden und zu testen sind.
 */
class ChargeRules
{
    /**
     * Was fehlt noch für "Freigegeben" (und alle späteren Status)? (Kap. 5.2)
     * Leere Liste = Freigabe möglich.
     *
     * @return array<int, array{key: string, title: string, text: string}>
     */
    public static function releaseProblems(Charge $charge): array
    {
        $problems = [];
        $site = $charge->disposalSite;

        // 1. VE: an DIESER Charge muss eine VE hängen (eine VE pro Baustelle reicht nicht)
        if ($site?->requires_ve && ! $charge->hasDocument(DocumentCategory::Ve)) {
            $problems[] = [
                'key' => 've',
                'title' => 'Verantwortliche Erklärung (VE) fehlt',
                'text' => "Ziel ist {$site->name}. Ohne VE für diese Charge kann sie nicht freigegeben werden.",
            ];
        }

        // 2. Analytik: an der Charge muss Deklaration/Analytik hängen.
        //    Einzige Ausnahme: Die Charge ist einem Sammelhaufwerk zugeordnet.
        if ($site?->requires_analysis
            && ! $charge->hasDocument(DocumentCategory::Analysis)
            && ! $charge->isAssignedToCollectionHeap()) {
            $problems[] = [
                'key' => 'analysis',
                'title' => 'Deklaration / Analytik fehlt',
                'text' => "Ziel ist {$site->name}. Dort ist eine Analytik für diese Charge Pflicht (Ausnahme: Sammelhaufwerk).",
            ];
        }

        // 3. Ausführung (Regie / Leistung / Festpreis) muss feststehen – der Fahrer braucht sie
        //    auf dem Steckbrief (Vorgabe Mike, 23.11.2026)
        if ($charge->execution_type === null) {
            $problems[] = [
                'key' => 'execution',
                'title' => 'Ausführung fehlt',
                'text' => 'Bitte festlegen, ob auf Regie, auf Leistung oder als Festpreis ausgeführt wird. Das steht auf dem Steckbrief für den Fahrer.',
            ];
        }

        // 4. Gefährlicher Abfall: Entsorgungsnachweis-Nr. und Entsorger (= Ziel) müssen ausgefüllt sein
        if ($charge->isHazardous()) {
            if (blank($charge->disposal_proof_number)) {
                $problems[] = [
                    'key' => 'proof_number',
                    'title' => 'Entsorgungsnachweis-Nr. fehlt',
                    'text' => 'Der AVV-Schlüssel ist als gefährlich (*) gekennzeichnet. Dafür ist die Entsorgungsnachweis-Nr. Pflicht.',
                ];
            }
            if (! $site) {
                $problems[] = [
                    'key' => 'disposer',
                    'title' => 'Entsorger fehlt',
                    'text' => 'Bei gefährlichem Abfall muss das Ziel (Entsorgungsstelle) eingetragen sein.',
                ];
            }
        }

        return $problems;
    }

    /**
     * Für die Anzeige (rote Hinweise): wie releaseProblems, aber "Ausführung fehlt"
     * erst ab "Beauftragt" – bei Anfrage/Angebot steht sie oft noch nicht fest.
     */
    public static function visibleProblems(Charge $charge): array
    {
        $early = $charge->status->step() !== null && $charge->status->step() < ChargeStatus::Ordered->step();

        return array_values(array_filter(
            self::releaseProblems($charge),
            fn ($problem) => ! ($early && $problem['key'] === 'execution'),
        ));
    }

    /** Darf die Charge auf diesen Status gesetzt werden? */
    public static function canSetStatus(Charge $charge, ChargeStatus $status): bool
    {
        return self::statusBlockReason($charge, $status) === null;
    }

    /** Warum geht dieser Status (noch) nicht? null = geht. */
    public static function statusBlockReason(Charge $charge, ChargeStatus $status): ?string
    {
        // Entfallene Schritte (Mike, 24.11.2026): Z0 "grüne Wiese" -> keine Probenahme/Deklaration,
        // Z0/Z1.1 -> wir sind Entsorger, keine Anfrage/kein Angebot beim Entsorger
        if (($skip = $charge->stepSkipReason($status)) !== null) {
            return "„{$status->label()}“ entfällt: {$skip}.";
        }

        if ($status->needsRelease() && ($problems = self::releaseProblems($charge)) !== []) {
            return "„{$status->label()}“ ist noch nicht möglich: ".implode(', ', array_column($problems, 'title')).'.';
        }

        return null;
    }

    /**
     * Status-Vorschlag beim Hochladen eines Dokuments (Mike, 25.11.2026):
     * nur vorwärts, nie auf einen entfallenen Schritt, nicht bei "Nicht beauftragt".
     * Das hochgeladene Dokument selbst zählt schon mit (z. B. VE erfüllt die VE-Pflicht).
     *
     * @return array{status: ChargeStatus, blocked: ?string}|null
     */
    public static function uploadStatusOffer(Charge $charge, DocumentCategory $category): ?array
    {
        $target = $category->statusAfterUpload();
        $current = $charge->status->step();
        if ($target === null || $current === null || $target->step() <= $current
            || $charge->stepSkipReason($target) !== null) {
            return null;
        }

        $blocked = null;
        if ($target->needsRelease()) {
            $solved = match ($category) {
                DocumentCategory::Ve => 've',
                DocumentCategory::Analysis => 'analysis',
                default => null,
            };
            $missing = array_filter(self::releaseProblems($charge), fn ($p) => $p['key'] !== $solved);
            if ($missing !== []) {
                $blocked = "„{$target->label()}“ geht noch nicht: ".implode(', ', array_column($missing, 'title')).'.';
            }
        }

        return ['status' => $target, 'blocked' => $blocked];
    }

    /**
     * Einstufung liegt über der max. Einstufung der Entsorgungsstelle? (Kap. 5.4)
     * Nur Warnung, blockiert nicht.
     */
    public static function classificationTooHigh(Charge $charge): bool
    {
        $max = $charge->disposalSite?->maxFor($charge->classification);

        return $charge->classification !== null && $charge->classification->isAbove($max);
    }

    /**
     * Straßenaufbruch: passt der AVV-Schlüssel zur Einstufung? (LfU-Merkblatt 3.4/1)
     * Nur Hinweis, blockiert nichts (Mike, 03.12.2026). null = passt oder noch offen.
     */
    public static function asphaltAvvHint(Charge $charge): ?string
    {
        $expected = $charge->classification?->isAsphalt() ? $charge->classification->avv_code : null;
        if ($expected === null || $charge->wasteCode === null || $charge->wasteCode->code === $expected) {
            return null;
        }
        $expectedLabel = WasteCode::where('code', $expected)->first()?->displayCode() ?? $expected;

        return "Zu „{$charge->classification->name}“ passt nach LfU-Merkblatt 3.4/1 der Schlüssel {$expectedLabel}, eingetragen ist {$charge->wasteCode->displayCode()}.";
    }

    /** Ist die Mengeneinheit an dieser Entsorgungsstelle erlaubt? (z. B. Grube Linden: nur t) */
    public static function unitAllowed(?DisposalSite $site, ?string $unit): bool
    {
        if ($site === null || $unit === null) {
            return true;
        }

        return match ($unit) {
            't' => $site->unit_tonnes,
            'm3' => $site->unit_cubic_meters,
            default => false,
        };
    }

    /**
     * Container dieser Charge, die auch an einer ANDEREN offenen Charge hängen (Kap. 5.5, Warnung).
     *
     * @return array<string, array<int, string>> Containernummer => Charge-Nummern
     */
    public static function containerConflicts(Charge $charge): array
    {
        $ids = $charge->containerIds();
        if ($ids === []) {
            return [];
        }

        $occupying = array_map(
            fn (ChargeStatus $s) => $s->value,
            array_filter(ChargeStatus::cases(), fn (ChargeStatus $s) => $s->occupiesContainers()),
        );

        $others = ChargeLocation::query()
            ->with('container', 'charge')
            ->where('type', LocationType::Container->value)
            ->whereIn('container_id', $ids)
            ->where('charge_id', '!=', $charge->id)
            ->whereHas('charge', fn ($q) => $q->whereIn('status', $occupying))
            ->get();

        $conflicts = [];
        foreach ($others as $location) {
            $conflicts[$location->container->number][] = $location->charge->number;
        }

        return $conflicts;
    }

    /**
     * Kurze Hinweise für die Spalte "Hinweise" in der Liste.
     *
     * @return array<int, array{text: string, kind: string}> kind: warn | info
     */
    public static function hints(Charge $charge): array
    {
        $hints = [];
        if (($days = $charge->staleDays()) !== null) {
            $hints[] = ['text' => "seit {$days} Tagen nicht bearbeitet", 'kind' => 'warn'];
        }
        if (! $charge->status->isArchived()) {
            foreach (self::visibleProblems($charge) as $problem) {
                $hints[] = ['text' => match ($problem['key']) {
                    've' => 'VE fehlt',
                    'analysis' => 'Analytik fehlt',
                    'execution' => 'Ausführung fehlt',
                    'proof_number' => 'Nachweis-Nr. fehlt',
                    'disposer' => 'Entsorger fehlt',
                }, 'kind' => 'warn'];
            }
            if (self::classificationTooHigh($charge)) {
                $hints[] = ['text' => 'Einstufung passt nicht zum Ziel', 'kind' => 'warn'];
            }
            if (self::asphaltAvvHint($charge) !== null) {
                $hints[] = ['text' => 'AVV passt nicht zur Einstufung', 'kind' => 'info'];
            }
        }
        if ($charge->isHazardous()) {
            $hints[] = ['text' => 'gefährlich', 'kind' => 'info'];
        }
        if ($charge->isFollowUpDue()) {
            $hints[] = ['text' => 'Wiedervorlage fällig', 'kind' => 'info'];
        }
        if ($charge->status === ChargeStatus::NotOrdered && $charge->not_ordered_reason) {
            $hints[] = ['text' => $charge->not_ordered_reason, 'kind' => 'neutral'];
        }

        return $hints;
    }
}
