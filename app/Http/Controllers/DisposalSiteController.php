<?php

namespace App\Http\Controllers;

use App\Models\Classification;
use App\Models\DisposalSite;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Entsorgungsstellen. Ansehen: Büro. Ändern: nur Vollzugriff (Routen).
 */
class DisposalSiteController extends Controller
{
    public function index(): View
    {
        $sites = DisposalSite::with('operator', 'maxClassification', 'maxAsphaltClassification')->orderBy('name')->get();

        return view('entsorgungsstellen.index', compact('sites'));
    }

    public function create(): View
    {
        return $this->form(new DisposalSite(['unit_tonnes' => true, 'unit_cubic_meters' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        $site = DisposalSite::create($this->validated($request));

        return redirect()->route('entsorgungsstellen.index')->with('status', "Entsorgungsstelle „{$site->name}“ wurde angelegt.");
    }

    public function edit(DisposalSite $disposalSite): View
    {
        return $this->form($disposalSite);
    }

    public function update(Request $request, DisposalSite $disposalSite): RedirectResponse
    {
        $disposalSite->update($this->validated($request));

        return redirect()->route('entsorgungsstellen.index')->with('status', 'Entsorgungsstelle wurde gespeichert.');
    }

    private function form(DisposalSite $site): View
    {
        return view('entsorgungsstellen.form', [
            'site' => $site,
            'operators' => Operator::orderBy('name')->get(),
            'classifications' => Classification::ordered()->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'operator_id' => ['nullable', Rule::exists('operators', 'id')->whereNull('deleted_at')],
            'street' => ['nullable', 'string', 'max:255'],
            'zip' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'max_classification_id' => ['nullable', Rule::exists('classifications', 'id')->where('scale', Classification::SOIL)],
            'max_asphalt_classification_id' => ['nullable', Rule::exists('classifications', 'id')->where('scale', Classification::ASPHALT)],
            'is_own' => ['boolean'],
            'requires_ve' => ['boolean'],
            'requires_analysis' => ['boolean'],
            'unit_tonnes' => ['boolean'],
            'unit_cubic_meters' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Mindestens eine Mengeneinheit muss erlaubt sein
        if (! $request->boolean('unit_tonnes') && ! $request->boolean('unit_cubic_meters')) {
            throw ValidationException::withMessages([
                'unit_tonnes' => 'Bitte mindestens eine Mengeneinheit erlauben (t oder m³).',
            ]);
        }

        return $data;
    }
}
