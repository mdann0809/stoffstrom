<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\ContainerOccupancy;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Document;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Papierkorb (Kap. 5.9): Löschen legt nur in den Papierkorb, dort wiederherstellen
 * oder – mit Rückfrage – endgültig löschen. Alles nur mit Vollzugriff.
 */
class TrashController extends Controller
{
    public function index(): View
    {
        return view('papierkorb.index', [
            'charges' => Charge::onlyTrashed()->with(['constructionSite' => fn ($q) => $q->withTrashed(), 'customer' => fn ($q) => $q->withTrashed()])->orderByDesc('deleted_at')->get(),
            'sites' => ConstructionSite::onlyTrashed()->with(['customer' => fn ($q) => $q->withTrashed()])->orderByDesc('deleted_at')->get(),
            'customers' => Customer::onlyTrashed()->orderByDesc('deleted_at')->get(),
            'heaps' => CollectionHeap::onlyTrashed()->orderByDesc('deleted_at')->get(),
            'operators' => Operator::onlyTrashed()->orderByDesc('deleted_at')->get(),
        ]);
    }

    // ---------- In den Papierkorb legen ----------

    public function deleteCharge(Charge $charge): RedirectResponse
    {
        // Sonst stünde der Container beim Fahrer als "belegt" mit einer gelöschten Charge da
        $occupied = ContainerOccupancy::with('container')->where('charge_id', $charge->id)->whereNull('ended_at')->get();
        if ($occupied->isNotEmpty()) {
            return back()->withErrors(['loeschen' => 'Diese Charge belegt noch Container '
                .$occupied->map(fn ($o) => $o->container->number)->sort()->join(', ')
                .'. Bitte die Container erst freigeben oder unter „Lagerorte“ entfernen.']);
        }
        $charge->delete();

        return redirect()->route('start')->with('status', "Charge {$charge->number} liegt jetzt im Papierkorb.");
    }

    public function deleteSite(ConstructionSite $site): RedirectResponse
    {
        if ($site->charges()->exists()) {
            return back()->withErrors(['loeschen' => 'Diese Baustelle hat noch Chargen. Bitte erst die Chargen löschen.']);
        }
        $site->delete();

        return redirect()->route('baustellen.index')->with('status', "Baustelle „{$site->name}“ liegt jetzt im Papierkorb.");
    }

    public function deleteCustomer(Customer $customer): RedirectResponse
    {
        if ($customer->is_internal) {
            return back()->withErrors(['loeschen' => 'Der interne Kunde kann nicht gelöscht werden.']);
        }
        if ($customer->constructionSites()->exists()) {
            return back()->withErrors(['loeschen' => 'Dieser Kunde hat noch Baustellen. Bitte erst die Baustellen löschen.']);
        }
        if ($customer->charges()->exists()) {
            return back()->withErrors(['loeschen' => 'Dieser Kunde hat noch Chargen ohne Baustelle. Bitte erst diese Chargen löschen.']);
        }
        $customer->delete();

        return redirect()->route('kunden.index')->with('status', "Kunde „{$customer->name}“ liegt jetzt im Papierkorb.");
    }

    public function deleteOperator(Operator $operator): RedirectResponse
    {
        $count = $operator->disposalSites()->withTrashed()->count();
        if ($count > 0) {
            return back()->withErrors(['loeschen' => "Dieser Betreiber hat noch {$count} Entsorgungsstelle(n). Bitte sie erst einem anderen Betreiber zuordnen."]);
        }
        $operator->delete();

        return redirect()->route('betreiber.index')->with('status', "Betreiber „{$operator->name}“ liegt jetzt im Papierkorb.");
    }

    // ---------- Wiederherstellen ----------

    public function restore(string $type, int $id): RedirectResponse
    {
        $model = $this->find($type, $id);

        // Erst das "Darüberliegende" wiederherstellen (Kunde vor Baustelle vor Charge)
        $parentTrashed = match ($type) {
            'charge' => $model->constructionSite()->withTrashed()->first()?->trashed()
                || $model->customer()->withTrashed()->first()?->trashed(),
            'baustelle' => $model->customer()->withTrashed()->first()?->trashed(),
            default => false,
        };
        if ($parentTrashed) {
            return back()->withErrors(['papierkorb' => $type === 'charge'
                ? 'Die Baustelle oder der Kunde dieser Charge liegt auch im Papierkorb. Bitte zuerst diese wiederherstellen.'
                : 'Der Kunde dieser Baustelle liegt auch im Papierkorb. Bitte zuerst den Kunden wiederherstellen.']);
        }

        $model->restore();

        return back()->with('status', 'Wiederhergestellt.');
    }

    // ---------- Endgültig löschen ----------

    public function forceDelete(string $type, int $id): RedirectResponse
    {
        $model = $this->find($type, $id);

        if ($type === 'baustelle' && Charge::withTrashed()->where('construction_site_id', $id)->exists()) {
            return back()->withErrors(['papierkorb' => 'An dieser Baustelle hängen noch Chargen (auch im Papierkorb). Bitte diese zuerst endgültig löschen.']);
        }
        if ($type === 'kunde' && ConstructionSite::withTrashed()->where('customer_id', $id)->exists()) {
            return back()->withErrors(['papierkorb' => 'An diesem Kunden hängen noch Baustellen (auch im Papierkorb). Bitte diese zuerst endgültig löschen.']);
        }

        if ($type === 'kunde' && Charge::withTrashed()->where('customer_id', $id)->exists()) {
            return back()->withErrors(['papierkorb' => 'An diesem Kunden hängen noch Chargen (auch im Papierkorb). Bitte diese zuerst endgültig löschen.']);
        }

        if ($type === 'betreiber' && DisposalSite::withTrashed()->where('operator_id', $id)->exists()) {
            return back()->withErrors(['papierkorb' => 'An diesem Betreiber hängen wieder Entsorgungsstellen. Bitte erst umhängen.']);
        }

        if ($model instanceof Charge) {
            self::forceDeleteCharge($model);
        } elseif ($model instanceof CollectionHeap) {
            self::forceDeleteHeap($model);
        } else {
            AuditLog::where('auditable_type', $model::class)->where('auditable_id', $model->id)->delete();
            if ($model instanceof Customer) {
                $model->contacts()->withTrashed()->forceDelete();
            }
            $model->forceDelete();
        }

        return back()->with('status', 'Endgültig gelöscht.');
    }

    /** Charge samt Dateien, Verlauf und Protokoll endgültig entfernen */
    public static function forceDeleteCharge(Charge $charge): void
    {
        foreach (Document::withTrashed()->where('charge_id', $charge->id)->get() as $document) {
            if ($document->path) {
                Storage::disk('local')->delete($document->path);
            }
        }
        Storage::disk('local')->deleteDirectory('dokumente/'.$charge->id);
        AuditLog::where('auditable_type', Charge::class)->where('auditable_id', $charge->id)->delete();
        // Verweise von Sammelhaufwerken lösen (Haufwerk bleibt bestehen)
        CollectionHeap::withTrashed()->where('charge_id', $charge->id)->update(['charge_id' => null]);
        CollectionHeap::withTrashed()->where('follow_up_charge_id', $charge->id)->update(['follow_up_charge_id' => null]);
        // Container-Belegungen bleiben erhalten, nur ohne Charge
        ContainerOccupancy::where('charge_id', $charge->id)->update(['charge_id' => null]);
        $charge->forceDelete(); // Lagerorte, Dokumente und Verlauf werden von der Datenbank mitgelöscht
    }

    /** Sammelhaufwerk samt Prüfberichten und Protokoll endgültig entfernen */
    public static function forceDeleteHeap(CollectionHeap $heap): void
    {
        foreach ($heap->documents()->withTrashed()->get() as $document) {
            if ($document->path) {
                Storage::disk('local')->delete($document->path);
            }
        }
        Storage::disk('local')->deleteDirectory('dokumente/haufwerke/'.$heap->id);
        AuditLog::where('auditable_type', CollectionHeap::class)->where('auditable_id', $heap->id)->delete();
        ChargeLocation::where('collection_heap_id', $heap->id)->delete();
        $heap->forceDelete();
    }

    private function find(string $type, int $id)
    {
        $class = match ($type) {
            'charge' => Charge::class,
            'baustelle' => ConstructionSite::class,
            'kunde' => Customer::class,
            'sammelhaufwerk' => CollectionHeap::class,
            'betreiber' => Operator::class,
            default => abort(404),
        };

        return $class::onlyTrashed()->findOrFail($id);
    }
}
