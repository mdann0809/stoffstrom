<?php

namespace App\Http\Controllers;

use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Betreiber von Entsorgungsstellen. Ansehen: Büro. Ändern: nur Vollzugriff (Routen).
 */
class OperatorController extends Controller
{
    public function index(): View
    {
        $operators = Operator::withCount('disposalSites')->orderBy('name')->get();

        return view('betreiber.index', compact('operators'));
    }

    public function create(): View
    {
        return view('betreiber.form', ['operator' => new Operator]);
    }

    public function store(Request $request): RedirectResponse
    {
        $operator = Operator::create($this->validated($request));

        return redirect()->route('betreiber.index')->with('status', "Betreiber „{$operator->name}“ wurde angelegt.");
    }

    public function edit(Operator $operator): View
    {
        return view('betreiber.form', compact('operator'));
    }

    public function update(Request $request, Operator $operator): RedirectResponse
    {
        $operator->update($this->validated($request));

        return redirect()->route('betreiber.index')->with('status', 'Betreiber wurde gespeichert.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'street' => ['nullable', 'string', 'max:255'],
            'zip' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
