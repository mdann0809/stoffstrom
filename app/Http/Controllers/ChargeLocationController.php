<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\Container;
use App\Services\ChargeRules;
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
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $type = LocationType::from($data['type']);
        if ($type === LocationType::Container && empty($data['container_id'])) {
            throw ValidationException::withMessages(['container_id' => 'Bitte einen Container auswählen.']);
        }
        if ($type !== LocationType::Container) {
            $data['container_id'] = null;
        }
        if ($type === LocationType::Container && $charge->locations()->where('container_id', $data['container_id'])->exists()) {
            return back()->with('status', 'Dieser Container ist schon als Lagerort eingetragen.');
        }

        $location = $charge->locations()->create($data);
        $location->load('container');
        $charge->logEvent('location', null, 'Lagerort hinzugefügt: '.$location->label());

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
        $location->delete();
        $charge->logEvent('location', null, 'Lagerort entfernt: '.$label);

        return back()->with('status', 'Lagerort wurde entfernt.');
    }
}
