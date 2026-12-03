<?php

namespace App\Services;

use App\Enums\ChargeStatus;
use App\Models\Charge;
use App\Models\ContainerOccupancy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Kennzahlen für die Startseite (Kap. 6.1):
 * offene Chargen · angekündigt (nächste Wochen) · Angebote zum Nachfassen · Handlungsbedarf
 */
class ChargeOverview
{
    /** So viele Wochen nach der aktuellen zählen als "nächste Wochen" */
    public const ANNOUNCED_WEEKS_AHEAD = 2;

    public int $open = 0;

    /** @var int[] */
    public array $announcedIds = [];

    /** @var int[] */
    public array $followUpIds = [];

    /** @var int[] */
    public array $actionIds = [];

    public Carbon $announcedUntil;

    /** Belegte Container ohne Charge ("Charge unbekannt" – Büro ordnet zu) */
    public int $unassignedContainers = 0;

    public static function compute(): self
    {
        $overview = new self;
        $overview->announcedUntil = Carbon::today()->addWeeks(self::ANNOUNCED_WEEKS_AHEAD)->endOfWeek();

        /** @var Collection<int, Charge> $charges */
        $charges = Charge::query()
            ->with(['wasteCode', 'classification', 'disposalSite.maxClassification', 'disposalSite.maxAsphaltClassification', 'documents:id,charge_id,category', 'locations.heap'])
            ->withMax('events', 'created_at')
            ->whereNotIn('status', [ChargeStatus::Completed->value, ChargeStatus::NotOrdered->value])
            ->get();

        $overview->open = $charges->count();

        foreach ($charges as $charge) {
            // Angekündigt: Status "Angekündigt" mit Termin bis Ende der übernächsten Woche (oder ohne Termin)
            if ($charge->status === ChargeStatus::Announced
                && ($charge->scheduled_date === null || $charge->scheduled_date->lte($overview->announcedUntil))) {
                $overview->announcedIds[] = $charge->id;
            }

            // Nachfassen: Wiedervorlage ist heute oder schon vorbei
            if ($charge->isFollowUpDue()) {
                $overview->followUpIds[] = $charge->id;
            }

            // Handlungsbedarf:
            //  - vor "Beauftragt" seit 6+ Tagen nicht bearbeitet -> nachhaken (Mike, 25.11.2026)
            //  - ab "Beauftragt" fehlen Unterlagen oder die Einstufung passt nicht zum Ziel
            if ($charge->staleDays() !== null
                || ($charge->status->step() >= ChargeStatus::Ordered->step()
                    && (ChargeRules::releaseProblems($charge) !== [] || ChargeRules::classificationTooHigh($charge)))) {
                $overview->actionIds[] = $charge->id;
            }
        }

        $overview->unassignedContainers = ContainerOccupancy::whereNull('ended_at')->whereNull('charge_id')->count();

        return $overview;
    }

    /** Sonderfilter der Kennzahl-Kacheln: Schlüssel => [Überschrift, Charge-IDs] */
    public function filters(): array
    {
        return [
            'angekuendigt' => ['Angekündigt bis KW '.$this->announcedUntil->isoWeek(), $this->announcedIds],
            'nachfassen' => ['Angebote zum Nachfassen', $this->followUpIds],
            'handlung' => ['Handlungsbedarf', $this->actionIds],
        ];
    }
}
