<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\WawiNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kunden. Ansehen: Büro (Vollzugriff + Nur lesen). Ändern: nur Vollzugriff (Routen).
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::search($request->query('q'))
            ->withCount('constructionSites')
            ->orderByDesc('is_internal')
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('kunden.index', compact('customers'));
    }

    public function create(): View
    {
        return view('kunden.create', ['customer' => new Customer]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->validated($request));

        return redirect()->route('kunden.show', $customer)
            ->with('status', "Kunde „{$customer->name}“ wurde angelegt.");
    }

    public function show(Customer $customer): View
    {
        $customer->load(['contacts', 'constructionSites', 'charges' => fn ($q) => $q->whereNull('construction_site_id')]);

        return view('kunden.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        return view('kunden.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request, $customer));

        return redirect()->route('kunden.show', $customer)->with('status', 'Kunde wurde gespeichert.');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        // "#100850" -> "100850"
        $request->merge(['number' => WawiNumber::normalize($request->input('number'))]);

        return $request->validate([
            'number' => ['nullable', 'string', 'max:20', Rule::unique('customers', 'number')->ignore($customer?->id)],
            'name' => ['required', 'string', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'zip' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
