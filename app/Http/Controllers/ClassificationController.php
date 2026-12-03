<?php

namespace App\Http\Controllers;

use App\Models\Classification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Einstufungsliste mit Rangfolge (Kap. 5.4). Ansehen: Büro. Ändern: nur Vollzugriff.
 */
class ClassificationController extends Controller
{
    public function index(): View
    {
        return view('einstufungen.index', ['classifications' => Classification::ordered()->get()]);
    }

    public function create(): View
    {
        $nextRank = (Classification::soil()->max('rank') ?? 0) + 10;

        return view('einstufungen.form', ['classification' => new Classification(['rank' => $nextRank, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $classification = Classification::create($this->validated($request));

        return redirect()->route('einstufungen.index')->with('status', "Einstufung „{$classification->name}“ wurde angelegt.");
    }

    public function edit(Classification $classification): View
    {
        return view('einstufungen.form', compact('classification'));
    }

    public function update(Request $request, Classification $classification): RedirectResponse
    {
        $classification->update($this->validated($request, $classification));

        return redirect()->route('einstufungen.index')->with('status', 'Einstufung wurde gespeichert.');
    }

    private function validated(Request $request, ?Classification $classification = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('classifications', 'name')->ignore($classification?->id)],
            'rank' => ['required', 'integer', 'min:0', 'max:100000'],
            'scale' => ['sometimes', Rule::in(array_keys(Classification::SCALES))],
            'is_active' => ['boolean'],
        ]);
    }
}
