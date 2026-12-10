<?php

namespace App\Http\Controllers;

use App\Enums\ChargeStatus;
use App\Enums\HeapKind;
use App\Enums\HeapStatus;
use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\Classification;
use App\Models\CollectionHeap;
use App\Models\CollectionHeapDocument;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Services\DocumentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sammelhaufwerke Grube Linden (Kap. 5.7 / 6.3). Ansehen: Büro. Ändern: nur Vollzugriff (Routen).
 */
class CollectionHeapController extends Controller
{
    public function index(Request $request): View
    {
        $showAll = $request->boolean('alle');
        $heaps = CollectionHeap::with(['charge.customer', 'charge.constructionSite', 'resultClassification'])
            ->when(! $showAll, fn ($q) => $q->whereNotIn('status', [HeapStatus::Released->value, HeapStatus::Rejected->value])
                ->orWhere('updated_at', '>=', now()->subDays(60)))
            ->orderByDesc('number')
            ->get();

        return view('sammelhaufwerke.index', [
            'heaps' => $heaps,
            'showAll' => $showAll,
        ]);
    }

    public function create(Request $request): View
    {
        return view('sammelhaufwerke.create', $this->formData(new CollectionHeap([
            'kind' => $request->input('art') === 'b' ? HeapKind::SingleCharge : HeapKind::SmallDeliveries,
            'charge_id' => $request->integer('charge') ?: null,
            'started_on' => today(),
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $number = $this->manualNumber($request);
        $heap = CollectionHeap::createWithNumber($this->validated($request), $number);
        $this->linkCharge($heap);

        return redirect()->route('sammelhaufwerke.show', $heap)->with('status', "{$heap->label()} wurde angelegt.");
    }

    public function show(CollectionHeap $heap): View
    {
        $heap->load(['charge.customer', 'charge.constructionSite', 'followUpCharge', 'resultClassification', 'documents']);

        return view('sammelhaufwerke.show', [
            'heap' => $heap,
            'assigned' => $heap->assignedCharges()->with(['customer', 'constructionSite'])->get(),
            'classifications' => Classification::soil()->where('is_active', true)->ordered()->get(),
            'linden' => CollectionHeap::disposalSite(),
        ]);
    }

    public function edit(CollectionHeap $heap): View
    {
        return view('sammelhaufwerke.edit', $this->formData($heap));
    }

    public function update(Request $request, CollectionHeap $heap): RedirectResponse
    {
        $number = $this->manualNumber($request, $heap);
        $heap->fill($this->validated($request));
        if ($number !== null) {
            $heap->number = $number;
        }
        $heap->save();
        $this->linkCharge($heap);

        return redirect()->route('sammelhaufwerke.show', $heap)->with('status', 'Sammelhaufwerk wurde gespeichert.');
    }

    /** Ablauf: "Abschließen → Zur Beprobung" und "Beprobung erfolgt" */
    public function updateStatus(Request $request, CollectionHeap $heap): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([HeapStatus::Filling->value, HeapStatus::ToSample->value, HeapStatus::Sampled->value])],
            'sampling_by' => ['nullable', 'string', 'max:255'],
            'sampling_date' => ['nullable', 'date'],
        ]);
        abort_if($heap->status->isFinal(), 400, 'Das Haufwerk ist schon abgeschlossen.');

        $new = HeapStatus::from($data['status']);
        $heap->status = $new;
        if ($new === HeapStatus::ToSample && ! $heap->closed_on) {
            $heap->closed_on = today();
        }
        if ($new === HeapStatus::Sampled) {
            $heap->sampling_by = $data['sampling_by'] ?? $heap->sampling_by;
            $heap->sampling_date = $data['sampling_date'] ?? $heap->sampling_date ?? today();
        }
        $heap->save();

        return back()->with('status', "{$heap->label()}: {$new->label()}");
    }

    /** "Analytik hochladen & freigeben": Prüfbericht + Ergebnis -> Freigegeben zur Verfüllung */
    public function release(Request $request, CollectionHeap $heap): RedirectResponse
    {
        abort_if($heap->status->isFinal(), 400, 'Das Haufwerk ist schon abgeschlossen.');
        $data = $this->validateResult($request, requireFile: $heap->documents()->doesntExist());

        DB::transaction(function () use ($request, $heap, $data) {
            $this->storeFiles($heap, $request->file('files', []));
            $heap->fill(['result_classification_id' => $data['result_classification_id'], 'result_notes' => $data['result_notes'] ?? null]);
            $heap->status = HeapStatus::Released;
            $heap->save();
        });

        return back()->with('status', "{$heap->label()} ist freigegeben zur Verfüllung.");
    }

    /** "Annahme verweigern": Ergebnis eintragen, Prüfbericht optional */
    public function reject(Request $request, CollectionHeap $heap): RedirectResponse
    {
        abort_if($heap->status->isFinal(), 400, 'Das Haufwerk ist schon abgeschlossen.');
        $data = $this->validateResult($request, requireFile: false);

        DB::transaction(function () use ($request, $heap, $data) {
            $this->storeFiles($heap, $request->file('files', []));
            $heap->fill(['result_classification_id' => $data['result_classification_id'], 'result_notes' => $data['result_notes'] ?? null]);
            $heap->status = HeapStatus::Rejected;
            $heap->save();
        });

        return back()->with('status', "{$heap->label()}: Annahme verweigert. Du kannst jetzt die Folge-Charge anlegen.");
    }

    /**
     * "Folge-Charge Fremdentsorgung anlegen" (Kap. 5.7): Kunde, Baustelle und Material übernehmen,
     * Ziel offen, Status "Anfrage Entsorger". Bei Kleinanlieferungen (Art a) mit dem internen Kunden
     * (Mike, 24.11.2026).
     */
    public function followUpCharge(CollectionHeap $heap): RedirectResponse
    {
        abort_unless($heap->status === HeapStatus::Rejected, 400);
        if ($heap->followUpCharge) {
            return redirect()->route('chargen.show', $heap->followUpCharge);
        }

        $charge = DB::transaction(function () use ($heap) {
            $source = $heap->kind === HeapKind::SingleCharge ? $heap->charge : null;
            if ($source) {
                $attributes = $source->only(['customer_id', 'construction_site_id', 'commercial_contact_id', 'contact_id', 'material', 'waste_code_id']);
            } else {
                $intern = Customer::where('is_internal', true)->firstOrFail();
                $site = ConstructionSite::firstOrCreate(
                    ['customer_id' => $intern->id, 'name' => "Grube Linden · {$heap->label()}"],
                    ['notes' => 'Angelegt für die Folge-Charge eines abgelehnten Sammelhaufwerks.'],
                );
                $attributes = ['customer_id' => $intern->id, 'construction_site_id' => $site->id, 'material' => "Material aus {$heap->label()}"];
            }

            $charge = Charge::createWithNumber($attributes + [
                'classification_id' => $heap->result_classification_id,
                'quantity' => $heap->quantity,
                'quantity_unit' => $heap->quantity !== null ? 't' : null,
                'quantity_approx' => $heap->kind === HeapKind::SmallDeliveries,
            ], ChargeStatus::Request);
            $charge->logEvent('system', 'Folge-Charge Fremdentsorgung angelegt', "Aus {$heap->label()} (Annahme verweigert).", ['collection_heap_id' => $heap->id]);

            $heap->follow_up_charge_id = $charge->id;
            $heap->save();
            $source?->logEvent('system', 'Folge-Charge angelegt', "{$heap->label()}: Annahme verweigert. Folge-Charge {$charge->number}.");

            return $charge;
        });

        return redirect()->route('chargen.show', $charge)->with('status', "Folge-Charge {$charge->number} wurde angelegt. Bitte Ziel wählen.");
    }

    // ---------- Dokumente ----------

    public function storeDocument(Request $request, CollectionHeap $heap): RedirectResponse
    {
        $request->validate($this->fileRules(required: true), $this->fileMessages());
        $this->storeFiles($heap, $request->file('files'));

        return back()->with('status', 'Dokument wurde hochgeladen.');
    }

    public function showDocument(CollectionHeapDocument $document): StreamedResponse
    {
        abort_unless($document->path && Storage::disk('local')->exists($document->path), 404);
        $inline = in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true);

        return Storage::disk('local')->response($document->path, $document->original_name, [
            'Content-Type' => $inline ? $document->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }

    public function destroyDocument(CollectionHeapDocument $document): RedirectResponse
    {
        $document->delete();

        return back()->with('status', "„{$document->original_name}“ wurde entfernt.");
    }

    // ---------- Papierkorb ----------

    public function destroy(CollectionHeap $heap): RedirectResponse
    {
        if ($heap->assignedCharges()->exists()) {
            return back()->withErrors(['loeschen' => 'Diesem Haufwerk sind noch Chargen zugeordnet. Bitte erst dort den Lagerort entfernen.']);
        }
        $heap->delete();

        return redirect()->route('sammelhaufwerke.index')->with('status', "{$heap->label()} liegt jetzt im Papierkorb.");
    }

    // ---------- Hilfen ----------

    private function formData(CollectionHeap $heap): array
    {
        return [
            'heap' => $heap,
            'charges' => Charge::with(['customer', 'constructionSite'])
                ->whereNotIn('status', [ChargeStatus::Completed->value, ChargeStatus::NotOrdered->value])
                ->orWhere('id', $heap->charge_id)
                ->orderByDesc('number')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        // Deutsche Zahlen erlauben: "640,5" -> 640.5 und "1.000" -> 1000
        $quantity = trim((string) $request->input('quantity'));
        if (str_contains($quantity, ',')) {
            $quantity = str_replace(['.', ','], ['', '.'], $quantity);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $quantity)) {
            $quantity = str_replace('.', '', $quantity);
        }
        $request->merge(['quantity' => $quantity === '' ? null : $quantity]);

        $data = $request->validate([
            'kind' => ['required', Rule::enum(HeapKind::class)],
            'area' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'quantity_as_of' => ['nullable', 'date'],
            'started_on' => ['nullable', 'date'],
            'sampling_by' => ['nullable', 'string', 'max:255'],
            'sampling_date' => ['nullable', 'date'],
            'charge_id' => ['nullable', Rule::exists('charges', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [], ['kind' => 'Art', 'area' => 'Lagerfläche', 'quantity' => 'Menge', 'charge_id' => 'Charge']);

        if ($data['kind'] === HeapKind::SingleCharge->value && empty($data['charge_id'])) {
            throw ValidationException::withMessages(['charge_id' => 'Bei einer Einzelcharge von einer Baustelle bitte die Charge auswählen.']);
        }
        if ($data['kind'] === HeapKind::SmallDeliveries->value) {
            $data['charge_id'] = null;
        }

        // Standort per Google-Maps-Link oder GPS (Mike, 10.12.2026)
        return $data + \App\Support\GeoPoint::fromRequest($request);
    }

    /**
     * Nummer von Hand (optional, frei tippbar, eindeutig – Mike 24.11.2026).
     * Leer = automatisch (neu) bzw. unverändert (bearbeiten). "S-HW-" wird nicht mitgespeichert.
     */
    private function manualNumber(Request $request, ?CollectionHeap $heap = null): ?string
    {
        $request->merge(['number' => CollectionHeap::cleanNumber($request->input('number'))]);
        $data = $request->validate([
            // Rule::unique prüft auch Haufwerke im Papierkorb (deren Nummer bleibt belegt)
            'number' => ['nullable', 'string', 'max:20', 'regex:/^[\pL\pN][\pL\pN ._\/-]*$/u',
                Rule::unique('collection_heaps', 'number')->ignore($heap?->id)],
        ], [
            'number.regex' => 'Die Nummer darf nur Buchstaben, Ziffern, Leerzeichen und . _ / - enthalten.',
            'number.unique' => 'Diese Nummer ist schon vergeben (ggf. auch im Papierkorb).',
        ], ['number' => 'Nummer']);

        return ($data['number'] ?? '') !== '' ? $data['number'] : null;
    }

    /** Art b: die verknüpfte Charge bekommt automatisch den Lagerort "Sammelhaufwerk" */
    private function linkCharge(CollectionHeap $heap): void
    {
        $charge = $heap->charge;
        if (! $charge || $charge->locations()->where('collection_heap_id', $heap->id)->exists()) {
            return;
        }
        $charge->locations()->create(['type' => LocationType::Heap, 'collection_heap_id' => $heap->id]);
        $charge->logEvent('location', null, 'Lagerort hinzugefügt: '.$heap->label());
    }

    private function validateResult(Request $request, bool $requireFile): array
    {
        return $request->validate([
            'result_classification_id' => ['required', Rule::exists('classifications', 'id')->where('scale', Classification::SOIL)],
            'result_notes' => ['nullable', 'string', 'max:5000'],
            ...$this->fileRules($requireFile),
        ], [
            'result_classification_id.required' => 'Bitte das Ergebnis (Einstufung) auswählen.',
            ...$this->fileMessages(),
        ]);
    }

    private function fileRules(bool $required): array
    {
        return [
            'files' => [$required ? 'required' : 'nullable', 'array', 'max:10'],
            'files.*' => ['file', 'max:'.DocumentStore::MAX_KB, 'extensions:'.implode(',', DocumentStore::EXTENSIONS)],
        ];
    }

    private function fileMessages(): array
    {
        return [
            'files.required' => 'Bitte den Prüfbericht (Analytik) auswählen.',
            'files.*.max' => 'Eine Datei ist größer als 20 MB.',
            'files.*.extensions' => 'Dieser Dateityp ist nicht erlaubt. Erlaubt sind PDF, Fotos (JPG, PNG, HEIC), E-Mails (.eml, .msg) und Office-Dateien.',
        ];
    }

    /** @param  UploadedFile[]  $files */
    private function storeFiles(CollectionHeap $heap, array $files): void
    {
        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $path = $file->storeAs('dokumente/haufwerke/'.$heap->id, Str::uuid().'.'.$extension, 'local');
            $heap->documents()->create([
                'original_name' => Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 200, '') ?: 'datei',
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => auth()->id(),
            ]);
        }
    }
}
