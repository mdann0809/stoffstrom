<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ansprechpartner eines Kunden (nur Vollzugriff).
 */
class ContactController extends Controller
{
    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $customer->contacts()->create($this->validated($request));

        return redirect()->route('kunden.show', $customer)->with('status', 'Ansprechpartner wurde hinzugefügt.');
    }

    public function edit(Contact $contact): View
    {
        return view('kunden.ansprechpartner', compact('contact'));
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $contact->update($this->validated($request));

        return redirect()->route('kunden.show', $contact->customer_id)->with('status', 'Ansprechpartner wurde gespeichert.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()->route('kunden.show', $contact->customer_id)
            ->with('status', "Ansprechpartner „{$contact->name}“ wurde entfernt.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'function' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
    }
}
