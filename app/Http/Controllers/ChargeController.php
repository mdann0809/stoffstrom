<?php

namespace App\Http\Controllers;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Enums\ExecutionType;
use App\Enums\HeapStatus;
use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\ChargeEvent;
use App\Models\Classification;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Container;
use App\Models\DisposalSite;
use App\Models\WasteCode;
use App\Services\ChargeOverview;
use App\Services\ChargeRules;
use App\Services\FinalReport;
use App\Support\GeoPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Chargen. Ansehen: Büro. Anlegen, Bearbeiten, Status: nur Vollzugriff (Routen).
 */
class ChargeController extends Controller
{
    /** Liste mit Suche und Statusfilter (Startseite) */
    public function index(Request $request): View
    {
        $overview = ChargeOverview::compute();
        $special = $overview->filters();

        $filter = (string) $request->query('filter', 'offen');
        if (! array_key_exists($filter, ChargeStatus::filters()) && ! array_key_exists($filter, $special)) {
            $filter = 'offen';
        }

        $query = Charge::query()
            ->with(['customer', 'constructionSite', 'wasteCode', 'classification', 'disposalSite.maxClassification', 'disposalSite.maxAsphaltClassification', 'documents:id,charge_id,category', 'locations.container', 'locations.heap'])
            ->withMax('events', 'created_at')
            ->search($request->query('q'));

        // Kacheln filtern nach den berechneten Chargen, sonst nach Status
        if (isset($special[$filter])) {
            $query->whereIn('id', $special[$filter][1]);
            $title = $special[$filter][0];
        } else {
            $query->statusFilter($filter);
            $title = $filter === 'offen' ? 'Offene Chargen' : 'Chargen · '.ChargeStatus::filters()[$filter][0];
        }

        $charges = $query->orderByDesc('number')->paginate(50)->withQueryString();

        return view('chargen.index', compact('charges', 'filter', 'overview', 'title'));
    }

    public function create(Request $request): View
    {
        $siteId = $request->integer('baustelle') ?: null;
        $charge = new Charge([
            // Aus Kunden- oder Baustellenseite heraus: Kunde (und Baustelle) schon vorausgewählt
            'customer_id' => $request->integer('kunde') ?: ($siteId ? ConstructionSite::find($siteId)?->customer_id : null),
            'construction_site_id' => $request->integer('baustelle') ?: null,
            'quantity_unit' => 't',
        ]);

        return view('chargen.create', $this->formData($charge));
    }

    public function store(Request $request): RedirectResponse
    {
        $start = $request->validate([
            'start_status' => ['nullable', Rule::in(array_keys(ChargeStatus::startOptions()))],
        ])['start_status'] ?? null;
        $charge = Charge::createWithNumber($this->validated($request), ChargeStatus::tryFrom((string) $start) ?? ChargeStatus::Arising);
        $charge->logEvent('system', 'Charge angelegt', null, ['status' => $charge->status->value]);

        return redirect()->route('chargen.show', $charge)->with('status', "Charge {$charge->number} wurde angelegt.");
    }

    public function show(Charge $charge): View
    {
        $charge->load([
            'customer', 'constructionSite', 'commercialContact', 'contact', 'wasteCode', 'classification',
            'disposalSite.operator', 'disposalSite.maxClassification', 'disposalSite.maxAsphaltClassification', 'locations.container', 'locations.heap',
            'documents', 'events.user',
        ]);

        return view('chargen.show', [
            'charge' => $charge,
            'problems' => ChargeRules::visibleProblems($charge),
            'releaseBlocked' => ChargeRules::releaseProblems($charge) !== [],
            // Häkchen "Status auf … setzen" beim Hochladen: Kategorie => [Status-Bezeichnung, Sperrgrund]
            'uploadOffers' => collect(DocumentCategory::cases())
                ->mapWithKeys(fn ($cat) => [$cat->value => ChargeRules::uploadStatusOffer($charge, $cat)])
                ->filter()
                ->map(fn ($o) => ['label' => $o['status']->label(), 'blocked' => $o['blocked']])
                ->all(),
            'avvHint' => ChargeRules::asphaltAvvHint($charge),
            'classificationTooHigh' => ChargeRules::classificationTooHigh($charge),
            'containerConflicts' => ChargeRules::containerConflicts($charge),
            'containers' => Container::with('currentOccupancy.charge')->where('is_active', true)->ordered()->get(),
            'openHeaps' => CollectionHeap::whereIn('status', [HeapStatus::Filling->value, HeapStatus::ToSample->value, HeapStatus::Sampled->value])->orderBy('number')->get(),
        ]);
    }

    /**
     * Steckbrief für die Fahrer als JPG-Bild (20:9, bei viel Inhalt länger, für WhatsApp) – ohne Preise, ohne interne Notizen,
     * ohne Fuhren-Tabelle (Änderung von Mike, 23.11.2026). Das Bild zeichnet der Browser (public/js/steckbrief.js).
     */
    public function factSheet(Charge $charge): View
    {
        $charge->load(['customer', 'constructionSite', 'contact', 'wasteCode', 'classification', 'disposalSite.operator', 'disposalSite.maxClassification', 'disposalSite.maxAsphaltClassification', 'locations.container', 'locations.heap']);
        $customer = $charge->customer;
        // Liegt die Charge in Containern, stehen Nummer und Standort auf dem Steckbrief,
        // aber kein Volumen – der Container ist vielleicht nicht ganz voll (Mike, 10.12.2026)
        $containers = $charge->locations
            ->filter(fn ($l) => $l->type === LocationType::Container && $l->container)
            ->map(fn ($l) => $l->container)
            ->unique('id')
            ->sortBy([fn ($a, $b) => strlen($a->number) <=> strlen($b->number), fn ($a, $b) => strcmp($a->number, $b->number)])
            ->map(fn ($c) => ['nummer' => $c->number, 'standort' => trim((string) $c->location) ?: null])
            ->values()->all();
        // Lagerorte ohne Container (Baustelle extern, Fläche, Sammelhaufwerk) mit Ortsbeschreibung
        // und GPS, damit der Fahrer nichts verwechselt (Mike, 10.12.2026)
        $storage = $charge->locations
            ->reject(fn ($l) => $l->type === LocationType::Container)
            ->map(function ($l) {
                // Fett nur der Name (z. B. „Sammelhaufwerk S-HW-2026-01“), Fläche und Beschreibung
                // in einer zweiten, normalen Zeile (Mike, 15.12.2026)
                $isHeap = $l->type === LocationType::Heap && $l->heap;
                $detail = collect([$isHeap ? $l->heap->area : null, $l->description])->filter()->join(' · ');
                $position = $l->position();

                return [
                    'text' => $isHeap ? $l->heap->label() : $l->type->label(),
                    'detail' => $detail !== '' ? $detail : null,
                    'gps' => $position ? GeoPoint::label(...$position) : null,
                    'karte' => $position ? GeoPoint::shortMapText(...$position) : null,
                ];
            })
            ->values()->all();
        $target = $charge->disposalSite;

        // Nur diese Angaben kommen aufs Bild
        $data = [
            'nummer' => $charge->number,
            // Vor „Freigegeben“ (und bei „Nicht beauftragt“): rotes Wasserzeichen (Mike, 10.12.2026)
            'freigegeben' => $charge->status->needsRelease(),
            'material' => $charge->material,
            'avv' => $charge->wasteCode?->displayCode() ?? '–',
            'einstufung' => $charge->classification?->name ?? '–',
            'gefaehrlich' => $charge->isHazardous(),
            'menge' => $charge->quantityLabel(),
            // Ohne Baustelle (Mike, 27.11.2026): Material liegt beim Kunden, dessen Adresse zählt
            'baustelle' => $charge->constructionSite ? $charge->siteLabel() : 'ohne Baustelle – beim Kunden',
            'baustelleAdresse' => $charge->pickupAddress() ?: null,
            'kunde' => $customer->nameWithNumber(),
            // Ohne Baustelle steht die Kundenadresse schon als Abholadresse da, dann nicht doppelt (null).
            // Mit Baustelle ist sie Pflicht für den Fahrer (Mike, 15.12.2026): '' = fehlt, wird rot angezeigt
            'kundeAdresse' => $charge->constructionSite ? ($customer->addressLine() ?: '') : null,
            'vorOrt' => $charge->contact?->label(),
            'telefon' => $charge->contact?->phone,
            'container' => $containers,
            'lagerorte' => $storage,
            'ziel' => $target ? $target->name.($target->type ? ' · '.$target->type : '') : null,
            'zielAdresse' => $target?->addressLine() ?: null,
            // „Annahme bis“ und „Betreiber“ entfallen, dafür die Telefonnummer der Annahme (Mike, 10.12.2026)
            'zielTelefon' => $target?->phone ?: null,
            'ausfuehrung' => $charge->execution_type?->label(),
            'hinweise' => $charge->driver_notes,
            'firma' => config('stoffstrom.firma.name').' · '.config('stoffstrom.firma.telefon'),
            'datum' => now()->format('d.m.Y'),
            'logo' => asset('images/logo-kieswerk.png'),
        ];

        return view('chargen.steckbrief', compact('charge', 'data'));
    }

    public function edit(Charge $charge): View
    {
        return view('chargen.edit', $this->formData($charge));
    }

    public function update(Request $request, Charge $charge): RedirectResponse
    {
        $charge->update($this->validated($request));

        return redirect()->route('chargen.show', $charge)->with('status', 'Charge wurde gespeichert.');
    }

    /** Status ändern – mit Prüfung der Freigabe-Bedingungen (Kap. 5.1 / 5.2) */
    public function updateStatus(Request $request, Charge $charge): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ChargeStatus::class)],
            'not_ordered_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $new = ChargeStatus::from($data['status']);
        $old = $charge->status;

        if ($new === $old) {
            return back()->with('status', 'Der Status ist unverändert.');
        }

        if (($reason = ChargeRules::statusBlockReason($charge, $new)) !== null) {
            throw ValidationException::withMessages(['status' => $reason])
                ->redirectTo(route('chargen.show', $charge).'#status-aendern');
        }

        $charge->status = $new;
        if ($new === ChargeStatus::NotOrdered) {
            $charge->not_ordered_reason = $data['not_ordered_reason'] ?? null;
        }
        $charge->save();

        $charge->logEvent('status', null, null, [
            'from' => $old->value,
            'to' => $new->value,
            'reason' => $new === ChargeStatus::NotOrdered ? $charge->not_ordered_reason : null,
        ]);

        // Ins Archiv (Abgeschlossen oder Nicht beauftragt, Mike 09.12.2026): Abschlussbericht automatisch
        // erstellen und herunterladen (der Browser macht das nach dem Neuladen)
        return back()->with('status', "Status geändert: {$old->label()} → {$new->label()}")
            ->with('abschlussbericht', $new->isArchived() && ! $old->isArchived());
    }

    /** Grundlage für den Abschlussbericht: Bericht-PDF + Liste der Dokumente (siehe FinalReport) */
    public function finalReportBase(Charge $charge): JsonResponse
    {
        $base = FinalReport::base($charge);

        return response()->json([
            'name' => 'Abschlussbericht '.$charge->number,
            'pdf' => base64_encode($base['pdf']),
            'sections' => $base['sections'],
            'documents' => $base['documents'],
        ]);
    }

    /** Fertigen Abschlussbericht vom Browser entgegennehmen und an der Charge speichern */
    public function storeFinalReport(Request $request, Charge $charge): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.FinalReport::MAX_KB, function ($attribute, $value, $fail) {
                // Echtes PDF? Am Dateianfang steht immer "%PDF-"
                if (! $value instanceof UploadedFile || (string) file_get_contents($value->getRealPath(), false, null, 0, 5) !== '%PDF-') {
                    $fail('Der Abschlussbericht ist kein gültiges PDF.');
                }
            }],
        ], [
            'file.max' => 'Der Abschlussbericht ist zu groß (höchstens 200 MB).',
        ]);

        $document = FinalReport::store($charge, $request->file('file'));
        session()->flash('status', "Abschlussbericht erstellt und heruntergeladen: {$document->original_name} – bitte im Erdprofi bei den Dokumenten ablegen.");

        return response()->json(['url' => route('dokumente.show', $document), 'name' => $document->original_name]);
    }

    /** "Nicht beauftragt" reaktivieren: zurück auf den Status davor */
    public function reactivate(Charge $charge): RedirectResponse
    {
        abort_unless($charge->status === ChargeStatus::NotOrdered, 400);

        $lastChange = $charge->events()
            ->where('type', 'status')
            ->get()
            ->first(fn (ChargeEvent $e) => ($e->data['to'] ?? null) === ChargeStatus::NotOrdered->value);
        $previous = ChargeStatus::tryFrom($lastChange?->data['from'] ?? '') ?? ChargeStatus::Offered;

        // Falls der alte Status inzwischen gesperrt wäre (z. B. VE fehlt), auf "Beauftragt" zurück
        if (! ChargeRules::canSetStatus($charge, $previous)) {
            $previous = ChargeStatus::Ordered;
        }

        $charge->status = $previous;
        $charge->not_ordered_reason = null;
        $charge->save();
        $charge->logEvent('status', 'Reaktiviert', null, ['from' => ChargeStatus::NotOrdered->value, 'to' => $previous->value]);

        return back()->with('status', "Charge reaktiviert, Status jetzt: {$previous->label()}");
    }

    // ---------- Hilfen ----------

    private function formData(Charge $charge): array
    {
        return [
            'charge' => $charge,
            'customers' => Customer::orderByDesc('is_internal')->orderBy('name')->get(),
            'sites' => ConstructionSite::with('customer')->get()
                ->sortBy(fn ($s) => [$s->customer->is_internal ? 0 : 1, $s->customer->name, $s->name])->values(),
            'contacts' => Contact::with('customer')->orderBy('name')->get(),
            'wasteCodes' => WasteCode::forSelectGrouped(),
            'classifications' => Classification::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $charge->classification_id))->ordered()->get(),
            'disposalSites' => DisposalSite::with('maxClassification')->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        // Deutsche Zahlen erlauben: "12,5" -> 12.5 und "1.000" -> 1000
        $quantity = trim((string) $request->input('quantity'));
        if (str_contains($quantity, ',')) {
            $quantity = str_replace(['.', ','], ['', '.'], $quantity);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $quantity)) {
            $quantity = str_replace('.', '', $quantity);
        }
        $request->merge(['quantity' => $quantity === '' ? null : $quantity]);
        // Nur Baustelle angegeben (z. B. ohne JavaScript): Kunde von der Baustelle übernehmen
        if (! $request->filled('customer_id') && $request->filled('construction_site_id')) {
            $request->merge(['customer_id' => ConstructionSite::whereKey($request->integer('construction_site_id'))->value('customer_id')]);
        }

        $data = $request->validate([
            // Kunde Pflicht, Baustelle optional (Mike, 27.11.2026)
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'construction_site_id' => ['nullable', Rule::exists('construction_sites', 'id')->whereNull('deleted_at')],
            'commercial_contact_id' => ['nullable', Rule::exists('contacts', 'id')->whereNull('deleted_at')],
            'contact_id' => ['nullable', Rule::exists('contacts', 'id')->whereNull('deleted_at')],
            'material' => ['required', 'string', 'max:255'],
            'waste_code_id' => ['nullable', 'exists:waste_codes,id'],
            'classification_id' => ['nullable', 'exists:classifications,id'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'quantity_unit' => ['nullable', Rule::in(array_keys(Charge::UNITS))],
            'quantity_approx' => ['boolean'],
            'sampling_by' => ['nullable', 'string', 'max:255'],
            'sampling_date' => ['nullable', 'date'],
            'greenfield' => ['boolean'],
            'disposal_proof_number' => ['nullable', 'string', 'max:50'],
            'disposal_site_id' => ['nullable', Rule::exists('disposal_sites', 'id')->whereNull('deleted_at')],
            'execution_type' => ['nullable', Rule::enum(ExecutionType::class)],
            'scheduled_date' => ['nullable', 'date'],
            'scheduled_is_week' => ['boolean'],
            'follow_up_date' => ['nullable', 'date'],
            'driver_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Baustelle und Ansprechpartner müssen zum Kunden gehören
        $customerId = (int) $data['customer_id'];
        if (! empty($data['construction_site_id']) && (int) ConstructionSite::find($data['construction_site_id'])?->customer_id !== $customerId) {
            throw ValidationException::withMessages(['construction_site_id' => 'Diese Baustelle gehört nicht zum gewählten Kunden.']);
        }
        foreach (['commercial_contact_id', 'contact_id'] as $field) {
            if (! empty($data[$field]) && (int) Contact::find($data[$field])?->customer_id !== $customerId) {
                throw ValidationException::withMessages([$field => 'Dieser Ansprechpartner gehört nicht zum gewählten Kunden.']);
            }
        }

        $classification = isset($data['classification_id']) ? Classification::find($data['classification_id']) : null;
        $target = isset($data['disposal_site_id']) ? DisposalSite::find($data['disposal_site_id']) : null;

        // Bei Z0 und Z1.1 sind immer wir der Entsorger: nur eigene Gruben/Lager als Ziel (Mike, 24.11.2026)
        if (in_array($classification?->name, Charge::OWN_DISPOSAL_CLASSIFICATIONS, true) && $target && ! $target->is_own) {
            throw ValidationException::withMessages([
                'disposal_site_id' => "Bei {$classification->name} sind wir selbst der Entsorger. Bitte eine eigene Grube bzw. ein eigenes Lager als Ziel wählen.",
            ]);
        }

        // Überdeckungsmaterial gibt es nur als Z0 oder Z1.1 (Mike, 24.11.2026)
        if ($classification && str_contains(mb_strtolower($data['material']), 'überdeck')
            && ! in_array($classification->name, Charge::COVER_MATERIAL_CLASSIFICATIONS, true)) {
            throw ValidationException::withMessages([
                'classification_id' => 'Überdeckungsmaterial gibt es nur als Z0 oder Z1.1. Bitte die Einstufung prüfen.',
            ]);
        }

        // "Grüne Wiese" gibt es nur für Boden Z0 (Mike, 24.11.2026)
        if (! empty($data['greenfield'])) {
            if ($classification?->name !== 'Z0') {
                throw ValidationException::withMessages([
                    'greenfield' => '„Grüne Wiese“ gilt nur für Boden Z0. Bitte als Einstufung Z0 wählen oder den Haken entfernen.',
                ]);
            }
        }

        // Mengeneinheit muss an der Entsorgungsstelle erlaubt sein (z. B. Grube Linden: nur Tonnen)
        $site = isset($data['disposal_site_id']) ? DisposalSite::find($data['disposal_site_id']) : null;
        if (filled($data['quantity'] ?? null) && ! ChargeRules::unitAllowed($site, $data['quantity_unit'] ?? null)) {
            throw ValidationException::withMessages([
                'quantity_unit' => "{$site->name} nimmt nur Mengen in ".implode(' oder ', $site->allowedUnits()).' an. Bitte die Menge in dieser Einheit angeben.',
            ]);
        }
        if (filled($data['quantity'] ?? null) && empty($data['quantity_unit'])) {
            throw ValidationException::withMessages(['quantity_unit' => 'Bitte eine Einheit (t oder m³) wählen.']);
        }

        return $data;
    }
}
