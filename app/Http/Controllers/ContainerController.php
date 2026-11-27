<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Container;
use App\Services\ContainerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Container-Übersicht und Stammdaten fürs Büro. Ansehen: Büro. Ändern/Zuordnen: Vollzugriff.
 * Die Fahrer-Ansicht steht in DriverContainerController.
 */
class ContainerController extends Controller
{
    public function index(): View
    {
        $containers = Container::with([
            'currentOccupancy.charge.customer', 'currentOccupancy.charge.constructionSite', 'currentOccupancy.startedBy', 'currentOccupancy.photos',
        ])->ordered()->get();

        return view('container.index', [
            'containers' => $containers,
            // Belegungen "Charge unbekannt" -> Büro ordnet zu
            'unassigned' => $containers->filter(fn ($c) => $c->currentOccupancy && $c->currentOccupancy->charge_id === null)->values(),
            'charges' => ContainerService::selectableCharges(),
        ]);
    }

    /** Büro ordnet einer Belegung ohne Charge die Charge zu */
    public function assign(Request $request, Container $container): RedirectResponse
    {
        $occupancy = $container->currentOccupancy;
        abort_unless($occupancy && $occupancy->charge_id === null, 400, 'Dieser Container hat keine Belegung ohne Charge.');

        $data = $request->validate(
            ['charge_id' => ['required', Rule::exists('charges', 'id')->whereNull('deleted_at')]],
            ['charge_id.required' => 'Bitte eine Charge auswählen.'],
        );
        $charge = Charge::findOrFail($data['charge_id']);
        ContainerService::assignCharge($occupancy, $charge);

        return redirect()->route('container.index')->with('status', "Container {$container->number} ist jetzt {$charge->number} zugeordnet.");
    }

    public function create(): View
    {
        return view('container.form', ['container' => new Container(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $container = Container::create($this->validated($request));

        return redirect()->route('container.index')->with('status', "Container {$container->number} wurde angelegt.");
    }

    public function edit(Container $container): View
    {
        return view('container.form', compact('container'));
    }

    public function update(Request $request, Container $container): RedirectResponse
    {
        $data = $this->validated($request, $container);
        // Ein belegter Container verschwände sonst aus der Fahrer-Liste
        if (empty($data['is_active']) && $container->is_active && $container->currentOccupancy) {
            throw ValidationException::withMessages(['is_active' => "Container {$container->number} ist noch belegt. Erst freigeben, dann ausmustern."]);
        }
        $notesChanged = ($data['notes'] ?? null) !== $container->notes;
        $container->fill($data);
        if ($notesChanged) {
            // Die Container-Notiz pflegt nur das Büro (Mike, 24.11.2026); im Verlauf sichtbar für die Fahrer
            $container->notes_updated_by = auth()->id();
            $container->notes_updated_at = now();
        }
        $container->save();
        if ($notesChanged) {
            $container->logEvent('note', 'Notiz (Büro): '.($container->notes ?: '(gelöscht)'));
        }

        return redirect()->route('container.index')->with('status', 'Container wurde gespeichert.');
    }

    private function validated(Request $request, ?Container $container = null): array
    {
        $request->merge(['number' => trim((string) $request->input('number'))]);

        return $request->validate([
            'number' => ['required', 'string', 'max:20', Rule::unique('containers', 'number')->ignore($container?->id)],
            'size_m3' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);
    }
}
