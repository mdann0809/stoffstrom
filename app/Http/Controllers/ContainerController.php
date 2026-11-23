<?php

namespace App\Http\Controllers;

use App\Models\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Container-Stammdaten (Version 1: nur Nummer + Größe). Ansehen: Büro. Ändern: Vollzugriff.
 */
class ContainerController extends Controller
{
    public function index(): View
    {
        return view('container.index', ['containers' => Container::ordered()->get()]);
    }

    public function create(): View
    {
        return view('container.form', ['container' => new Container(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $container = Container::create($this->validated($request));

        return redirect()->route('container.index')->with('status', "Container {$container->number} wurde angelegt.");
    }

    public function edit(Container $container): View
    {
        return view('container.form', compact('container'));
    }

    public function update(Request $request, Container $container): RedirectResponse
    {
        $container->update($this->validated($request, $container));

        return redirect()->route('container.index')->with('status', 'Container wurde gespeichert.');
    }

    private function validated(Request $request, ?Container $container = null): array
    {
        $request->merge(['number' => trim((string) $request->input('number'))]);

        return $request->validate([
            'number' => ['required', 'string', 'max:20', Rule::unique('containers', 'number')->ignore($container?->id)],
            'size_m3' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);
    }
}
