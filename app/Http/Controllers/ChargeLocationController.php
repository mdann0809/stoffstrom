<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Exceptions\ContainerOccupiedException;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\CollectionHeap;
use App\Models\Container;
use App\Services\ContainerService;
use App\Support\GeoPoint;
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
                throw ValidationException::withMessages(['collection_heap_id' => "{$heap->label()} ist schon abgeschlossen ({$heap->status->label()})."]);
            }
        }
        if ($type !== LocationType::Container) {
            $data['container_id'] = null;
        }
        if ($type !== LocationType::Heap) {
            $data['collection_heap_id'] = null;
        }
        // Baustelle extern / Fläche: Standort per Google-Maps-Link oder GPS (Mike, 10.12.2026).
        // Container haben ihren eigenen Standort, Sammelhaufwerke auch.
        $data += in_array($type, [LocationType::Site, LocationType::Area], true)
            ? GeoPoint::fromRequest($request)
            : ['latitude' => null, 'longitude' => null];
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

    /** Ortsbeschreibung und Standort eines Lagerorts ändern (Mike, 10.12.2026) */
    public function update(Request $request, Charge $charge, ChargeLocation $location): RedirectResponse
    {
        abort_unless($location->charge_id === $charge->id, 404);

        $data = $request->validate(['description' => ['nullable', 'string', 'max:255']]);
        if ($location->hasOwnPosition()) {
            $data += GeoPoint::fromRequest($request);
        }

        $before = $location->label().(($p = $location->position()) ? ' ('.GeoPoint::label(...$p).')' : '');
        $location->update($data);
        $location->load('container', 'heap');
        $after = $location->label().(($p = $location->position()) ? ' ('.GeoPoint::label(...$p).')' : '');
        if ($before !== $after) {
            $charge->logEvent('location', null, "Lagerort geändert: {$before} → {$after}");
        }

        return back()->with('status', 'Lagerort wurde gespeichert.');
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
