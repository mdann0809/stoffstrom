<?php

namespace App\Services;

use App\Enums\ChargeStatus;
use App\Enums\ContainerStatus;
use App\Enums\LocationType;
use App\Exceptions\ContainerOccupiedException;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\Container;
use App\Models\ContainerOccupancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Container-Abläufe (Kap. 6.4) und ihre Regeln an einer Stelle.
 *
 * Entscheidungen von Mike (24.11.2026):
 * - Fahrer wählen Chargen von "Beauftragt" bis "Läuft".
 * - Erste Belegung einer Charge im Status Freigegeben/Angekündigt -> automatisch "Läuft".
 * - Letzter Container der Charge freigegeben -> automatisch "Entsorgt", auch wenn für die
 *   Freigabe noch etwas fehlt (dann mit Warnung an das Büro).
 * - Lagerort "Container" an der Charge und "Belegt" beim Fahrer sind dasselbe (Abgleich).
 *
 * Ergänzt 15.12.2026:
 * - Charge im Büro auf "Entsorgt" (oder weiter, bzw. "Nicht beauftragt") -> ihre Container werden frei.
 * - Automatisch "Entsorgt" nur, wenn die Charge sonst nirgends mehr liegt (kein Haufwerk,
 *   keine Fläche, keine Baustelle als Lagerort übrig).
 */
class ContainerService
{
    /** Chargen, die der Fahrer bei "Neue Belegung" wählen kann */
    public const SELECTABLE_STATUSES = [ChargeStatus::Ordered, ChargeStatus::Released, ChargeStatus::Announced, ChargeStatus::Running];

    public static function selectableCharges(): Collection
    {
        return Charge::with(['customer', 'constructionSite', 'wasteCode'])
            ->whereIn('status', array_map(fn ($s) => $s->value, self::SELECTABLE_STATUSES))
            ->orderByDesc('number')
            ->get();
    }

    // ---------- Belegen ----------

    /**
     * Container belegen. $charge = null: "Charge unbekannt – Büro ordnet zu".
     *
     * @param  UploadedFile[]  $photos
     */
    public static function occupy(Container $container, ?Charge $charge, ?string $location = null, array $photos = [], ?string $note = null): ContainerOccupancy
    {
        return DB::transaction(function () use ($container, $charge, $location, $photos, $note) {
            // Nur der erste Klick zählt: "frei/beim Kunden -> belegt" in einem einzigen Datenbank-Schritt.
            // Hat ein anderer den Container inzwischen belegt, ändert sich keine Zeile.
            $claimed = Container::whereKey($container->id)
                ->where('status', '!=', ContainerStatus::Occupied->value)
                ->update(['status' => ContainerStatus::Occupied->value, 'updated_at' => now()]);
            if ($claimed === 0) {
                throw new ContainerOccupiedException("{$container->label()} ist inzwischen schon belegt. Bitte die Seite neu laden.");
            }

            $occupancy = $container->occupancies()->create([
                'charge_id' => $charge?->id,
                'location' => $location,
                'started_at' => now(),
                'started_by' => auth()->id(),
            ]);
            $container->status = ContainerStatus::Occupied;
            if (filled($location)) {
                $container->location = $location;
            }
            $container->status_note = self::cleanNote($note);
            $container->save();

            self::storePhotos($container, $photos, $occupancy);

            $noteText = $container->status_note ? " · Notiz: {$container->status_note}" : '';
            if ($charge) {
                $container->logEvent('occupied', "belegt mit {$charge->number} · {$charge->material}{$noteText}", $charge->id);
                self::linkCharge($charge, $container);
            } else {
                $container->logEvent('occupied', "belegt – Charge unbekannt, Büro ordnet zu{$noteText}");
                NotificationCenter::notifyOffice(
                    "Container {$container->number} belegt ohne Charge",
                    trim('Bitte Charge zuordnen. '.($location ? "Standort: {$location}. " : '').($container->status_note ? "Notiz Fahrer: {$container->status_note}. " : '').(count($photos) ? count($photos).' Foto(s).' : 'Kein Foto.')),
                    route('container.index').'#container-'.$container->id,
                    'warn',
                );
            }

            return $occupancy;
        });
    }

    /** Büro ordnet einer Belegung "Charge unbekannt" die Charge zu */
    public static function assignCharge(ContainerOccupancy $occupancy, Charge $charge): void
    {
        DB::transaction(function () use ($occupancy, $charge) {
            $occupancy->update(['charge_id' => $charge->id]);
            $container = $occupancy->container;
            $container->logEvent('assigned', "Charge zugeordnet: {$charge->number} · {$charge->material}", $charge->id);
            self::linkCharge($charge, $container);
        });
    }

    // ---------- Freigeben, beim Kunden, zurück ----------

    /**
     * "Entleert – Container freigeben". Gibt die noch belegten Container derselben Charge zurück.
     *
     * @return array{charge: ?Charge, remaining: array<int, string>, disposed: bool, otherLocations: array<int, string>}
     */
    public static function release(Container $container): array
    {
        return DB::transaction(function () use ($container) {
            // Doppelt gedrückt? Nur freigeben, wenn er in diesem Moment noch belegt ist.
            $claimed = Container::whereKey($container->id)
                ->where('status', ContainerStatus::Occupied->value)
                ->update(['status' => ContainerStatus::Free->value, 'updated_at' => now()]);
            if ($claimed === 0) {
                $container->refresh();

                return ['charge' => null, 'remaining' => [], 'disposed' => false, 'otherLocations' => []];
            }

            $occupancy = $container->currentOccupancy;
            $charge = $occupancy?->charge;

            $occupancy?->update(['ended_at' => now(), 'ended_by' => auth()->id()]);
            $container->status = ContainerStatus::Free;
            $container->status_note = null; // die Fahrer-Notiz gehört zur Belegung
            $container->save();
            $container->logEvent('released', 'Entleert – freigegeben'.($charge ? " ({$charge->number})" : ''), $charge?->id);

            if (! $charge) {
                return ['charge' => null, 'remaining' => [], 'disposed' => false, 'otherLocations' => []];
            }

            // Lagerort an der Charge entfernen (Abgleich), im Verlauf der Charge vermerken
            $charge->locations()->where('type', LocationType::Container->value)->where('container_id', $container->id)->delete();
            $charge->logEvent('location', null, "{$container->label()} entleert und freigegeben (Fahrer: ".(auth()->user()?->name ?? '–').').');

            $remaining = self::openContainerNumbers($charge);
            $otherLocations = $remaining === [] ? self::otherLocationLabels($charge) : [];
            $disposed = $remaining === [] && $otherLocations === [] && self::autoDisposed($charge, $container);

            return ['charge' => $charge, 'remaining' => $remaining, 'disposed' => $disposed, 'otherLocations' => $otherLocations];
        });
    }

    /** Leer beim Kunden abgestellt – mit kurzer Notiz, z. B. "geplant: Bauschutt Kirchfeld" */
    public static function placeAtCustomer(Container $container, ?string $location, ?string $note = null): void
    {
        $container->status = ContainerStatus::AtCustomer;
        if (filled($location)) {
            $container->location = $location;
        }
        $container->status_note = self::cleanNote($note);
        $container->save();
        $container->logEvent('at_customer', 'leer beim Kunden abgestellt'.($location ? ": {$location}" : '')
            .($container->status_note ? " · Notiz: {$container->status_note}" : ''));
    }

    /** Leer vom Kunden zurückgeholt -> frei */
    public static function returnEmpty(Container $container, ?string $location, ?string $note = null): void
    {
        $container->status = ContainerStatus::Free;
        if (filled($location)) {
            $container->location = $location;
        }
        $container->status_note = self::cleanNote($note);
        $container->save();
        $container->logEvent('returned', 'leer zurückgeholt – frei'.($location ? ": {$location}" : '')
            .($container->status_note ? " · Notiz: {$container->status_note}" : ''));
    }

    private static function cleanNote(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : $note;
    }

    // ---------- Abgleich mit Lagerorten im Büro ----------

    /** Büro hat an der Charge den Lagerort "Container" eingetragen */
    public static function onChargeLocationAdded(Charge $charge, Container $container): void
    {
        $occupancy = $container->currentOccupancy;

        if (! $occupancy && $container->status !== ContainerStatus::Occupied) {
            self::occupy($container, $charge);
        } elseif ($occupancy && $occupancy->charge_id === null) {
            self::assignCharge($occupancy, $charge);
        }
        // Belegt mit einer anderen Charge: nichts ändern – die Charge zeigt bereits eine Warnung
    }

    /** Büro hat den Lagerort "Container" an der Charge entfernt */
    public static function onChargeLocationRemoved(Charge $charge, Container $container): void
    {
        $occupancy = $container->currentOccupancy;
        if ($occupancy && $occupancy->charge_id === $charge->id) {
            $occupancy->update(['ended_at' => now(), 'ended_by' => auth()->id()]);
            $container->status = ContainerStatus::Free;
            $container->status_note = null;
            $container->save();
            $container->logEvent('released', "Lagerort im Büro entfernt ({$charge->number}) – Container frei", $charge->id);
        }
    }

    /**
     * Charge hat einen Status erreicht, in dem sie keine Container mehr belegt (Entsorgt, Abgerechnet,
     * Abgeschlossen, Nicht beauftragt): alle ihre Container freigeben. Gibt die Nummern zurück.
     *
     * @return array<int, string>
     */
    public static function releaseAllForCharge(Charge $charge): array
    {
        return DB::transaction(function () use ($charge) {
            $containers = ContainerOccupancy::with('container')
                ->where('charge_id', $charge->id)->whereNull('ended_at')->get()
                ->map->container->filter();

            // Ältere Einträge ohne Belegung: Lagerort "Container" an der Charge, Container steht auf belegt
            $legacy = $charge->locations()->where('type', LocationType::Container->value)->with('container')->get()
                ->map->container->filter()
                ->filter(fn (Container $c) => $c->status === ContainerStatus::Occupied && ! $c->currentOccupancy()->exists());

            $released = [];
            foreach ($containers->concat($legacy)->unique('id') as $container) {
                $occupancy = $container->currentOccupancy()->first();
                if ($occupancy && $occupancy->charge_id !== $charge->id) {
                    continue; // inzwischen mit einer anderen Charge belegt
                }
                $occupancy?->update(['ended_at' => now(), 'ended_by' => auth()->id()]);
                $container->status = ContainerStatus::Free;
                $container->status_note = null;
                $container->save();
                $container->logEvent('released', "Charge {$charge->number} auf „{$charge->status->label()}“ gesetzt – Container frei", $charge->id);
                $released[] = $container->number;
            }

            $charge->locations()->where('type', LocationType::Container->value)->delete();
            if ($released) {
                sort($released);
                $charge->logEvent('location', null, 'Container '.implode(', ', $released)." freigegeben (Status „{$charge->status->label()}“).");
            }

            return $released;
        });
    }

    // ---------- Fotos ----------

    /** @param  UploadedFile[]  $photos */
    public static function storePhotos(Container $container, array $photos, ?ContainerOccupancy $occupancy = null): int
    {
        foreach ($photos as $photo) {
            $extension = strtolower($photo->getClientOriginalExtension()) ?: 'jpg';
            $path = $photo->storeAs('dokumente/container/'.$container->id, Str::uuid().'.'.$extension, 'local');
            $container->photos()->create([
                'container_occupancy_id' => $occupancy?->id,
                'original_name' => Str::limit(basename(str_replace('\\', '/', $photo->getClientOriginalName())), 200, '') ?: 'foto.jpg',
                'path' => $path,
                'mime_type' => $photo->getMimeType(),
                'size' => $photo->getSize(),
                'uploaded_by' => auth()->id(),
            ]);
        }

        return count($photos);
    }

    // ---------- Hilfen ----------

    /**
     * Ist der Container mit einer ANDEREN Charge belegt? Gibt deren Nummer zurück, sonst null.
     * "Charge unbekannt" zählt nicht – die Zuordnung ist ja gerade erwünscht.
     */
    public static function occupyingChargeNumber(Container $container, Charge $charge): ?string
    {
        $occupancy = $container->currentOccupancy()->first();
        if ($occupancy && $occupancy->charge_id !== null && $occupancy->charge_id !== $charge->id) {
            return Charge::withTrashed()->find($occupancy->charge_id)?->number ?? 'einer anderen Charge';
        }

        // Ältere Einträge ohne Belegung: Lagerort an einer anderen offenen Charge
        $occupying = array_map(fn (ChargeStatus $s) => $s->value, array_filter(ChargeStatus::cases(), fn ($s) => $s->occupiesContainers()));
        $other = ChargeLocation::where('container_id', $container->id)
            ->where('type', LocationType::Container->value)
            ->where('charge_id', '!=', $charge->id)
            ->whereHas('charge', fn ($q) => $q->whereIn('status', $occupying))
            ->with('charge')->first();

        return $other?->charge->number;
    }

    /** Container-Nummern, die noch mit dieser Charge belegt sind */
    public static function openContainerNumbers(Charge $charge): array
    {
        return ContainerOccupancy::with('container')
            ->where('charge_id', $charge->id)->whereNull('ended_at')->get()
            ->map(fn ($o) => $o->container->number)->sort()->values()->all();
    }

    /** Lagerorte der Charge außer Containern (Haufwerk, Fläche, Baustelle) – solange es die gibt, nicht automatisch "Entsorgt" */
    public static function otherLocationLabels(Charge $charge): array
    {
        return $charge->locations()->where('type', '!=', LocationType::Container->value)->get()
            ->map(fn (ChargeLocation $l) => $l->label())->values()->all();
    }

    /** Lagerort an der Charge anlegen (falls noch nicht da) und ggf. automatisch "Läuft" */
    private static function linkCharge(Charge $charge, Container $container): void
    {
        $exists = $charge->locations()->where('type', LocationType::Container->value)->where('container_id', $container->id)->exists();
        if (! $exists) {
            $charge->locations()->create(['type' => LocationType::Container, 'container_id' => $container->id]);
            $charge->logEvent('location', null, "{$container->label()} belegt (".(auth()->user()?->name ?? '–').').');
        }

        if (in_array($charge->status, [ChargeStatus::Released, ChargeStatus::Announced], true)) {
            $old = $charge->status;
            $charge->status = ChargeStatus::Running;
            $charge->save();
            $charge->logEvent('status', 'Automatisch (erste Container-Belegung)', null, ['from' => $old->value, 'to' => ChargeStatus::Running->value]);
        }
    }

    /** Letzter Container frei -> Charge automatisch "Entsorgt" + Hinweis ans Büro */
    private static function autoDisposed(Charge $charge, Container $container): bool
    {
        $step = $charge->status->step();
        if ($step === null || $step >= ChargeStatus::Disposed->step()) {
            return false; // "Nicht beauftragt" oder schon entsorgt/abgerechnet/abgeschlossen
        }

        $old = $charge->status;
        $charge->status = ChargeStatus::Disposed;
        $charge->save();
        $charge->logEvent('status', "Automatisch (letzter Container {$container->number} freigegeben)", null, ['from' => $old->value, 'to' => ChargeStatus::Disposed->value]);

        $problems = array_column(ChargeRules::releaseProblems($charge->fresh()), 'title');
        NotificationCenter::notifyOffice(
            "Charge {$charge->number} automatisch „Entsorgt“",
            "{$charge->material} · letzter Container {$container->number} wurde freigegeben."
                .($problems ? ' Achtung, es fehlt noch: '.implode(', ', $problems).'.' : ''),
            route('chargen.show', $charge),
            $problems ? 'warn' : 'info',
        );

        return true;
    }
}
