<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\Container;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Operator;
use Illuminate\View\View;

/**
 * Änderungsprotokoll ansehen (Büro): pro Charge, Container, Kunde, Baustelle, Entsorgungsstelle, Betreiber.
 */
class AuditLogController extends Controller
{
    /** Erlaubte Typen in der Adresse => [Modell, Bezeichnung, Anzeige-Feld, Zurück-Route] */
    private const TYPES = [
        'charge' => [Charge::class, 'Charge', 'number', 'chargen.show'],
        'container' => [Container::class, 'Container', 'number', 'container.index'],
        'kunde' => [Customer::class, 'Kunde', 'name', 'kunden.show'],
        'baustelle' => [ConstructionSite::class, 'Baustelle', 'name', 'baustellen.show'],
        'entsorgungsstelle' => [DisposalSite::class, 'Entsorgungsstelle', 'name', 'entsorgungsstellen.index'],
        'betreiber' => [Operator::class, 'Betreiber', 'name', 'betreiber.index'],
        'sammelhaufwerk' => [CollectionHeap::class, 'Sammelhaufwerk', 'number', 'sammelhaufwerke.show'],
    ];

    public function show(string $type, int $id): View
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        [$class, $label, $field, $backRoute] = self::TYPES[$type];

        $query = $class::query();
        if (method_exists($class, 'bootSoftDeletes')) {
            $query->withTrashed();
        }
        $model = $query->findOrFail($id);

        $back = str_ends_with($backRoute, '.index') ? route($backRoute) : route($backRoute, $model);

        return view('protokoll.show', [
            'title' => $label.' '.$model->{$field},
            'back' => $back,
            'logs' => $model->auditLogs()->with('user')->get(),
        ]);
    }
}
