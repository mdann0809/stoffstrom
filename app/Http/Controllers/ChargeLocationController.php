<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\CollectionHeap;
use App\Services\ChargeRules;
use App\Services\ContainerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Lagerorte einer Charge hinzufügen / entfernen (nur Vollzugriff).
 */
class ChargeLocationController extends Controller
{
    public function store(Request $request, Charge $charge): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(LocationType::class)],
            'container_id' => ['nullable', 'exists:containers,id'],
            'collection_heap_id' => ['nullable', Rule::exists('collection_heaps', 'id')->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $type = LocationType::from($data['type']);
        if ($type === LocationType::Container && empty($data['container_id'])) {
            throw ValidationException::withMessages(['container_id' => 'Bitte einen Container auswählen.']);
        }
        if ($type === LocationType::Heap) {
            $heap = CollectionHeap::find($data['collection_heap_id'] ?? null);
            if (! $heap) {
                throw ValidationException::withMessages(['collection_heap_id' => 'Bitte ein Sammelhaufwerk auswählen.']);
            }
            if ($heap->status->isFinal()) {
                throw ValidationException::withMessages(['collection_heap_id' => "Sammelhaufwerk {$heap->number} ist schon abgeschlossen ({$heap->status->label()})."]);
            }
        }
        if ($type !== LocationType::Container) {
            $data['container_id'] = null;
        }
        if ($type !== LocationType::Heap) {
            $data['collection_heap_id'] = null;
        }
        if ($type === LocationType::Container && $charge->locations()->where('container_id', $data['container_id'])->exists()) {
            return back()->with('status', 'Dieser Container ist schon als Lagerort eingetragen.');
        }
        if ($type === LocationType::Heap && $charge->locations()->where('collection_heap_id', $data['collection_heap_id'])->exists()) {
            return back()->with('status', 'Dieses Sammelhaufwerk ist schon als Lagerort eingetragen.');
        }

        $location = $charge->locations()->create($data);
        $location->load('container', 'heap');
        $charge->logEvent('location', null, 'Lagerort hinzugefügt: '.$location->label());

        // Abgleich: Lagerort "Container" = Container belegt mit dieser Charge (Mike, 24.11.2026)
        if ($type === LocationType::Container) {
            ContainerService::onChargeLocationAdded($charge, $location->container);
        }

        // Warnung, wenn der Container an einer anderen offenen Charge hängt (blockiert nicht)
        $charge->load('locations');
        $conflicts = ChargeRules::containerConflicts($charge);
        $message = 'Lagerort wurde hinzugefügt.';
        if ($type === LocationType::Container && isset($conflicts[$location->container->number])) {
            $message .= ' Achtung: Container '.$location->container->number.' hängt auch an '.implode(', ', $conflicts[$location->container->number]).'.';
        }

        return back()->with('status', $message);
    }

    public function destroy(Charge $charge, ChargeLocation $location): RedirectResponse
    {
        abort_unless($location->charge_id === $charge->id, 404);

        $label = $location->label();
        $container = $location->type === LocationType::Container ? $location->container : null;
        $location->delete();
        $charge->logEvent('location', null, 'Lagerort entfernt: '.$label);
        if ($container) {
            ContainerService::onChargeLocationRemoved($charge, $container);
        }

        return back()->with('status', 'Lagerort wurde entfernt.');
    }
}
