<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Exceptions\ContainerOccupiedException;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\CollectionHeap;
use App\Models\Container;
use App\Services\ContainerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        // Ein Container kann nicht doppelt belegt werden (Mike, 24.11.2026 – vorher nur Warnung)
        if ($type === LocationType::Container) {
            $container = Container::findOrFail($data['container_id']);
            if (($other = ContainerService::occupyingChargeNumber($container, $charge)) !== null) {
                throw ValidationException::withMessages([
                    'container_id' => "{$container->label()} ist schon mit {$other} belegt. Er muss erst entleert und freigegeben werden.",
                ]);
            }
        }

        try {
            $location = DB::transaction(function () use ($charge, $data, $type) {
                $location = $charge->locations()->create($data);
                $location->load('container', 'heap');
                $charge->logEvent('location', null, 'Lagerort hinzugefügt: '.$location->label());

                // Abgleich: Lagerort "Container" = Container belegt mit dieser Charge (Mike, 24.11.2026)
                if ($type === LocationType::Container) {
                    ContainerService::onChargeLocationAdded($charge, $location->container);
                }

                return $location;
            });
        } catch (ContainerOccupiedException $e) {
            throw ValidationException::withMessages(['container_id' => $e->getMessage()]);
        }

        return back()->with('status', 'Lagerort wurde hinzugefügt: '.$location->label().'.');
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
