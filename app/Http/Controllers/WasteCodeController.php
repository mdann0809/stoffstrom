<?php

namespace App\Http\Controllers;

use App\Models\WasteCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AVV-Abfallschlüssel: nur Ansicht. Die Liste wird aus der amtlichen Quelle eingespielt.
 */
class WasteCodeController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        $codes = WasteCode::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")))
            ->orderByDesc('usage_count')
            ->orderBy('code')
            ->paginate(100)
            ->withQueryString();

        return view('avv.index', compact('codes'));
    }
}
