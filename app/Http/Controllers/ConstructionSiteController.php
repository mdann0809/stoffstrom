<?php

namespace App\Http\Controllers;

use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Support\WawiNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Baustellen. Ansehen: Büro. Ändern: nur Vollzugriff (Routen).
 */
class ConstructionSiteController extends Controller
{
    public function index(Request $request): View
    {
        $sites = ConstructionSite::search($request->query('q'))
            ->with('customer')
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('baustellen.index', compact('sites'));
    }

    public function create(Request $request): View
    {
        // Aus der Kundenseite heraus ist der Kunde schon vorausgewählt
        $site = new ConstructionSite(['customer_id' => $request->integer('kunde') ?: null]);

        return view('baustellen.create', ['site' => $site, 'customers' => $this->customerOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $site = ConstructionSite::create($this->validated($request));

        // Kam der Nutzer aus "Neue Charge", geht es dorthin zurück (Baustelle schon ausgewählt)
        if ($request->input('zurueck') === 'charge') {
            return redirect()->route('chargen.create', ['baustelle' => $site->id])
                ->with('status', "Baustelle „{$site->name}“ wurde angelegt. Jetzt die Charge erfassen.");
        }

        return redirect()->route('baustellen.show', $site)
            ->with('status', "Baustelle „{$site->name}“ wurde angelegt.");
    }

    public function show(ConstructionSite $site): View
    {
        $site->load('customer.contacts');

        return view('baustellen.show', compact('site'));
    }

    public function edit(ConstructionSite $site): View
    {
        return view('baustellen.edit', ['site' => $site, 'customers' => $this->customerOptions()]);
    }

    public function update(Request $request, ConstructionSite $site): RedirectResponse
    {
        $site->update($this->validated($request, $site));

        return redirect()->route('baustellen.show', $site)->with('status', 'Baustelle wurde gespeichert.');
    }

    private function customerOptions()
    {
        return Customer::orderByDesc('is_internal')->orderBy('name')->get();
    }

    private function validated(Request $request, ?ConstructionSite $site = null): array
    {
        $request->merge(['number' => WawiNumber::normalize($request->input('number'))]);

        return $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'number' => ['nullable', 'string', 'max:20', Rule::unique('construction_sites', 'number')->ignore($site?->id)],
            'name' => ['required', 'string', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'zip' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
