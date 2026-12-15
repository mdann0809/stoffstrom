<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Enums\ExecutionType;
use App\Enums\HeapStatus;
use App\Enums\LocationType;
use App\Models\Concerns\Auditable;
use App\Support\WawiNumber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Charge = ein Entsorgungsvorgang (ein Material von einer Baustelle).
 * Die Fachregeln (Freigabe, Warnungen) stehen in App\Services\ChargeRules.
 */
#[Fillable([
    'customer_id', 'construction_site_id', 'commercial_contact_id', 'contact_id', 'material', 'waste_code_id', 'classification_id',
    'quantity', 'quantity_unit', 'quantity_approx', 'sampling_by', 'sampling_date', 'greenfield',
    'disposal_proof_number', 'disposal_site_id', 'execution_type', 'scheduled_date', 'scheduled_is_week',
    'follow_up_date', 'not_ordered_reason', 'driver_notes',
])]
class Charge extends Model
{
    use Auditable, SoftDeletes;

    public function auditLabels(): array
    {
        return [
            'status' => 'Status',
            'customer_id' => 'Kunde',
            'construction_site_id' => 'Baustelle',
            'commercial_contact_id' => 'Kaufmännischer Ansprechpartner',
            'contact_id' => 'Kontakt vor Ort',
            'material' => 'Material',
            'waste_code_id' => 'AVV-Schlüssel',
            'classification_id' => 'Einstufung',
            'quantity' => 'Menge',
            'quantity_unit' => 'Einheit',
            'quantity_approx' => 'Menge ca.',
            'sampling_by' => 'Probenahme Gutachter/Labor',
            'sampling_date' => 'Probenahme Datum',
            'greenfield' => 'Z0 grüne Wiese',
            'disposal_proof_number' => 'Entsorgungsnachweis-Nr.',
            'disposal_site_id' => 'Ziel',
            'execution_type' => 'Ausführung',
            'scheduled_date' => 'Termin',
            'scheduled_is_week' => 'Termin nur KW',
            'follow_up_date' => 'Wiedervorlage',
            'not_ordered_reason' => 'Grund Nicht-Beauftragung',
            'driver_notes' => 'Hinweise für Fahrer',
        ];
    }

    public function auditRelations(): array
    {
        return [
            'customer_id' => [Customer::class, 'nameWithNumber'],
            'construction_site_id' => [ConstructionSite::class, 'name'],
            'commercial_contact_id' => [Contact::class, 'label'],
            'contact_id' => [Contact::class, 'label'],
            'waste_code_id' => [WasteCode::class, 'displayCode'],
            'classification_id' => [Classification::class, 'name'],
            'disposal_site_id' => [DisposalSite::class, 'name'],
        ];
    }

    /**
     * Bei diesen Einstufungen sind immer wir der Entsorger (eigene Grube):
     * "Anfrage Entsorger" und "Angebot Entsorger" entfallen (Mike, 24.11.2026).
     * Das Angebot an den Kunden bleibt.
     */
    public const OWN_DISPOSAL_CLASSIFICATIONS = ['Z0', 'Z1.1'];

    /** Überdeckungsmaterial gibt es nur in diesen Einstufungen (Mike, 24.11.2026) */
    public const COVER_MATERIAL_CLASSIFICATIONS = ['Z0', 'Z1.1'];

    /** Nachhaken: Chargen vor "Beauftragt", die so viele Tage nicht bearbeitet wurden (Mike, 25.11.2026) */
    public const STALE_DAYS = 6;

    /** Erlaubte Mengeneinheiten: gespeicherter Wert => Anzeige */
    public const UNITS = ['t' => 't', 'm3' => 'm³'];

    protected $attributes = ['status' => 'arising', 'greenfield' => false];

    protected function casts(): array
    {
        return [
            'status' => ChargeStatus::class,
            'execution_type' => ExecutionType::class,
            'quantity' => 'decimal:2',
            'quantity_approx' => 'boolean',
            'sampling_date' => 'date',
            'greenfield' => 'boolean',
            'scheduled_date' => 'date',
            'scheduled_is_week' => 'boolean',
            'follow_up_date' => 'date',
        ];
    }

    // ---------- Beziehungen ----------

    public function constructionSite(): BelongsTo
    {
        return $this->belongsTo(ConstructionSite::class);
    }

    /** Kontakt vor Ort auf der Baustelle (steht auch im Steckbrief für die Fahrer) */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /** Kaufmännischer Ansprechpartner: Angebot, Auftrag, Rechnung (Mike, 10.12.2026) */
    public function commercialContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'commercial_contact_id');
    }

    public function wasteCode(): BelongsTo
    {
        return $this->belongsTo(WasteCode::class);
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(Classification::class);
    }

    public function disposalSite(): BelongsTo
    {
        return $this->belongsTo(DisposalSite::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ChargeLocation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ChargeEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Kunde der Charge. Steht direkt an der Charge, damit es auch Chargen ohne Baustelle gibt
     * (Privatkunden, Kunden- = Baustellenadresse; Mike, 27.11.2026). Mit Baustelle ist es
     * immer deren Kunde (siehe booted()).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    protected static function booted(): void
    {
        // Mit Baustelle: Kunde immer passend zur Baustelle halten
        static::saving(function (Charge $charge) {
            if ($charge->construction_site_id && ($charge->isDirty('construction_site_id') || ! $charge->customer_id)) {
                $charge->customer_id = ConstructionSite::withTrashed()->whereKey($charge->construction_site_id)->value('customer_id');
                $charge->unsetRelation('customer');
            }
        });

        // Auf "Entsorgt" (oder weiter / "Nicht beauftragt") gesetzt: Container wieder freigeben (Mike, 15.12.2026)
        static::updated(function (Charge $charge) {
            if (! $charge->wasChanged('status')) {
                return;
            }
            $old = ChargeStatus::tryFrom((string) $charge->getRawOriginal('status'));
            if (($old === null || $old->occupiesContainers()) && ! $charge->status->occupiesContainers()) {
                \App\Services\ContainerService::releaseAllForCharge($charge);
            }
        });
    }

    /** Fehlenden Kunden aus der Baustelle übernehmen (alte Daten, z. B. ein älteres Backup) */
    public static function fillCustomerFromSite(): void
    {
        DB::table('charges')->whereNull('customer_id')->whereNotNull('construction_site_id')->update([
            'customer_id' => DB::raw('(select customer_id from construction_sites where construction_sites.id = charges.construction_site_id)'),
        ]);
    }

    /** z. B. „Kirchfeld #15957“ oder „ohne Baustelle“ */
    public function siteLabel(): string
    {
        return $this->constructionSite?->nameWithNumber() ?? 'ohne Baustelle';
    }

    /** Wo ist das Material? Adresse der Baustelle, ohne Baustelle die des Kunden */
    public function pickupAddress(): string
    {
        return $this->constructionSite
            ? $this->constructionSite->addressLine()
            : (string) $this->customer?->addressLine();
    }

    // ---------- Fachliche Hilfen ----------

    /** Gefährlicher Abfall: automatisch aus dem AVV-Schlüssel (* in der AVV) */
    public function isHazardous(): bool
    {
        return (bool) $this->wasteCode?->is_hazardous;
    }

    /** Hängt an dieser Charge ein Dokument der Kategorie? */
    public function hasDocument(DocumentCategory $category): bool
    {
        if ($this->relationLoaded('documents')) {
            return $this->documents->contains(fn (Document $d) => $d->category === $category);
        }

        return $this->documents()->where('category', $category->value)->exists();
    }

    /**
     * Ist die Charge einem Sammelhaufwerk zugeordnet? (Ausnahme bei der Analytik-Pflicht, Kap. 5.2)
     * Die Zuordnung reicht – die Charge darf sofort freigegeben werden, die Analytik des
     * Haufwerks kommt später (Mike, 24.11.2026). Ein Haufwerk mit "Annahme verweigert"
     * oder im Papierkorb zählt nicht.
     */
    public function isAssignedToCollectionHeap(): bool
    {
        return $this->locations
            ->where('type', LocationType::Heap)
            ->contains(fn (ChargeLocation $l) => $l->heap && ! $l->heap->trashed() && $l->heap->status !== HeapStatus::Rejected);
    }

    /** Sammelhaufwerke dieser Charge */
    public function heaps(): array
    {
        return $this->locations->where('type', LocationType::Heap)->map->heap->filter()->values()->all();
    }

    /** Container, die an dieser Charge hängen */
    public function containerIds(): array
    {
        return $this->locations
            ->where('type', LocationType::Container)
            ->pluck('container_id')
            ->filter()
            ->values()
            ->all();
    }

    // ---------- Anzeige ----------

    /** z. B. "ca. 1.000 m³" */
    public function quantityLabel(): string
    {
        if ($this->quantity === null) {
            return '–';
        }
        $value = (float) $this->quantity;
        if (floor($value) == $value) {
            $number = number_format($value, 0, ',', '.');                         // 1000 -> "1.000"
        } else {
            $number = rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ','); // 12.50 -> "12,5"
        }

        return trim(($this->quantity_approx ? 'ca. ' : '').$number.' '.(self::UNITS[$this->quantity_unit] ?? ''));
    }

    /** z. B. "KW 48" oder "02.12.2026" */
    public function scheduleLabel(): string
    {
        if (! $this->scheduled_date) {
            return '–';
        }
        if ($this->scheduled_is_week) {
            $date = $this->scheduled_date;
            $label = 'KW '.$date->isoWeek();

            return $date->isoWeekYear() === now()->isoWeekYear() ? $label : $label.'/'.$date->isoWeekYear();
        }

        return $this->scheduled_date->format('d.m.Y');
    }

    public function isFollowUpDue(): bool
    {
        return $this->follow_up_date !== null
            && $this->follow_up_date->lte(Carbon::today())
            && ! $this->status->isArchived();
    }

    /**
     * Wann wurde die Charge zuletzt bearbeitet? Jede Änderung an der Charge und jeder
     * Eintrag im Verlauf zählt (Notiz, Telefonnotiz, E-Mail, Upload, Statuswechsel …).
     * Schneller mit withMax('events', 'created_at') in der Abfrage.
     */
    public function lastActivityAt(): Carbon
    {
        $lastEvent = array_key_exists('events_max_created_at', $this->attributes)
            ? $this->attributes['events_max_created_at']
            : $this->events()->max('created_at');

        $times = array_filter([$this->updated_at, $this->created_at, $lastEvent ? Carbon::parse($lastEvent) : null]);

        return max($times);
    }

    /**
     * Liegt die Charge? Nur vor "Beauftragt" (Anfall … Angebot an Kunde), nicht "Nicht beauftragt"
     * (Archiv). Gibt die Tage ohne Bearbeitung zurück, sonst null (Mike, 25.11.2026).
     */
    public function staleDays(): ?int
    {
        $step = $this->status->step();
        if ($step === null || $step >= ChargeStatus::Ordered->step()) {
            return null;
        }

        $days = (int) $this->lastActivityAt()->copy()->startOfDay()->diffInDays(Carbon::today());

        return $days >= self::STALE_DAYS ? $days : null;
    }

    // ---------- Verlauf ----------

    /** Eintrag in den Verlauf schreiben (mit angemeldetem Benutzer und jetziger Zeit) */
    public function logEvent(string $type, ?string $title = null, ?string $body = null, array $data = []): ChargeEvent
    {
        return $this->events()->create([
            'user_id' => auth()->id(),
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data ?: null,
            'occurred_at' => now(),
        ]);
    }

    // ---------- Suche und Filter ----------

    /** Ein Suchfeld über Charge-Nr., Material, AVV, Baustelle, Kunde und #Nummern (Kap. 6.1) */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $number = WawiNumber::normalize($term);

        return $query->where(function (Builder $q) use ($term, $number) {
            $q->where('number', 'like', "%{$term}%")
                ->orWhere('material', 'like', "%{$term}%")
                ->orWhereHas('wasteCode', fn (Builder $w) => $w->where('code', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"))
                ->orWhereHas('constructionSite', fn (Builder $s) => $s->search($term))
                ->orWhereHas('customer', fn (Builder $c) => $c->search($term))
                ->orWhereHas('disposalSite', fn (Builder $d) => $d->where('name', 'like', "%{$term}%"));
            if ($number !== $term) {
                $q->orWhere('number', 'like', "%{$number}%");
            }
        });
    }

    // ---------- Ablauf: was entfällt? ----------

    /** Z0 oder Z1.1: wir sind selbst der Entsorger */
    public function isOwnDisposal(): bool
    {
        return in_array($this->classification?->name, self::OWN_DISPOSAL_CLASSIFICATIONS, true);
    }

    /** Grundlegende Charakterisierung wird nur bei DK 0 bis DK III gebraucht (Mike, 24.11.2026) */
    public function needsCharacterization(): bool
    {
        return str_starts_with((string) $this->classification?->name, 'DK');
    }

    /** Warum entfällt dieser Schritt? null = entfällt nicht */
    public function stepSkipReason(ChargeStatus $status): ?string
    {
        if ($this->greenfield && in_array($status, [ChargeStatus::Sampling, ChargeStatus::Sampled, ChargeStatus::Declaration], true)) {
            return 'Z0 „grüne Wiese“';
        }
        if ($this->isOwnDisposal() && in_array($status, [ChargeStatus::Request, ChargeStatus::DisposerOffer], true)) {
            return 'wir sind Entsorger ('.$this->classification->name.')';
        }

        return null;
    }

    /** Warum entfällt dieses Dokument? null = entfällt nicht */
    public function documentSkipReason(DocumentCategory $category): ?string
    {
        return match ($category) {
            DocumentCategory::Analysis => $this->stepSkipReason(ChargeStatus::Declaration),
            DocumentCategory::Request, DocumentCategory::DisposerOffer => $this->stepSkipReason(ChargeStatus::Request),
            default => null,
        };
    }

    /** Statusfilter: offen, angebot, lauf, archiv, alle */
    public function scopeStatusFilter(Builder $query, string $filter): Builder
    {
        $statuses = ChargeStatus::filters()[$filter][1] ?? null;

        return $statuses === null
            ? $query
            : $query->whereIn('status', array_map(fn ($s) => $s->value, $statuses));
    }

    // ---------- Charge-Nummer ----------

    /**
     * Nächste freie Nummer im Jahr, z. B. CH-2026-0142.
     * Zählt fortlaufend pro Jahr, auch gelöschte Chargen (Papierkorb) behalten ihre Nummer.
     */
    public static function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "CH-{$year}-";

        $last = static::withTrashed()
            ->where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Neue Charge speichern und dabei sicher eine eindeutige Nummer vergeben.
     * Start ist "Anfall" – oder "Anfrage Entsorger", wenn die Deklaration schon vorliegt.
     */
    public static function createWithNumber(array $attributes, ChargeStatus $start = ChargeStatus::Arising): self
    {
        return DB::transaction(function () use ($attributes, $start) {
            $charge = new static($attributes);
            $charge->number = static::nextNumber();
            // Entfällt der Startschritt (z. B. "Anfrage Entsorger" bei Z0), zum nächsten Schritt springen
            $flow = ChargeStatus::flow();
            for ($i = $start->step(); $i !== null && $i < count($flow) - 1 && $charge->stepSkipReason($flow[$i]) !== null; $i++);
            $charge->status = $flow[$i] ?? $start;
            $charge->created_by = auth()->id();
            $charge->save();

            return $charge;
        });
    }
}
