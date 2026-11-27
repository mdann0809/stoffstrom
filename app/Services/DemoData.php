<?php

namespace App\Services;

use App\Enums\ChargeStatus;
use App\Enums\ContainerStatus;
use App\Enums\DocumentCategory;
use App\Enums\HeapKind;
use App\Enums\HeapStatus;
use App\Enums\LocationType;
use App\Http\Controllers\TrashController;
use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ChargeLocation;
use App\Models\Classification;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\Container;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Operator;
use App\Models\WasteCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demodaten zum Ausprobieren (Kap. 10) – abgeleitet aus dem Entwurf in docs/entwurf/.
 * Alle Namen und Nummern sind erfunden. Alles ist mit is_demo markiert und lässt sich
 * vollständig wieder entfernen. NIE auf dem Live-System verwenden.
 *
 * Demo-Chargen haben eigene Nummern (DEMO-0141 …), damit die echte Zählung CH-JJJJ-NNNN nicht gestört wird.
 */
class DemoData
{
    public static function exists(): bool
    {
        return Charge::withTrashed()->where('is_demo', true)->exists();
    }

    public static function install(): int
    {
        AuditLog::$enabled = false;

        try {
            return DB::transaction(fn () => self::build());
        } finally {
            AuditLog::$enabled = true;
        }
    }

    private static function build(): int
    {
        $today = Carbon::today();
        $weekDate = fn (int $offsetWeeks) => $today->copy()->addWeeks($offsetWeeks)->startOfWeek()->addDays(2);

        // ---------- Stammdaten ----------
        $customer = function (string $number, string $name, string $city) {
            return self::demo(new Customer, [
                'number' => Customer::where('number', $number)->exists() ? null : $number,
                'name' => $name, 'city' => $city,
            ]);
        };
        $site = function (Customer $c, ?string $number, string $name, ?string $city = null) {
            return self::demo(new ConstructionSite, [
                'customer_id' => $c->id,
                'number' => $number && ! ConstructionSite::where('number', $number)->exists() ? $number : null,
                'name' => $name, 'city' => $city,
            ]);
        };

        $schmid = $customer('100912', 'Schmid Bau KG', 'Pfarrkirchen');
        $huber = $customer('100850', 'Huber Tiefbau GmbH', 'Vilshofen');
        $markt = $customer('100123', 'Markt Ortenburg', 'Ortenburg');
        $wimmer = $customer('100377', 'Bau Wimmer GmbH', 'Fürstenzell');
        $aidenbach = $customer('100955', 'Bauherrengem. Aidenbach', 'Aidenbach');
        $lechner = $customer('100488', 'Lechner Erdbau', 'Ortenburg');
        $intern = Customer::where('is_internal', true)->firstOrFail();

        $maier = $huber->contacts()->create(['name' => 'Hr. Maier', 'function' => 'Bauleiter', 'phone' => '0170 1234567']);

        $rottal = $site($schmid, '16021', 'Gewerbegebiet Rottal-Süd');
        $kirchfeld = $site($huber, '15957', 'Baugebiet Kirchfeld', 'Vilshofen');
        $amBach = $site($huber, '15802', 'Erschließung Am Bach', 'Aldersbach');
        $kanal = $site($markt, '15990', 'Kanalsanierung Marktplatz', 'Ortenburg');
        $bauhof = $site($markt, null, 'Bauhof, Umbau Halle', 'Ortenburg');
        $efh = $site($wimmer, '16003', 'Neubau EFH', 'Fürstenzell');
        $garage = $site($aidenbach, '16030', 'Abbruch Garage', 'Aidenbach');
        $radweg = $site($lechner, '15911', 'Radweg Ortenburg–Vilshofen', 'Ortenburg');
        $brecher = $site($intern, null, 'Störstoffe aus Brecheranlage');

        $operator = self::demo(new Operator, ['name' => 'Demo Entsorgung GmbH (erfunden)']);
        $deponie = self::demo(new DisposalSite, ['operator_id' => $operator->id, 'name' => 'Deponie (Demo)', 'type' => 'Deponie', 'unit_tonnes' => true, 'unit_cubic_meters' => false]);
        $sortier = self::demo(new DisposalSite, ['operator_id' => $operator->id, 'name' => 'Sortieranlage (Demo)', 'type' => 'Sortieranlage', 'unit_tonnes' => true, 'unit_cubic_meters' => true]);

        $containers = [];
        foreach (['07' => 20, '09' => 30, '12' => 20, '23' => 10] as $number => $size) {
            $containers[$number] = Container::where('number', $number)->first()
                ?? self::demo(new Container, ['number' => $number, 'size_m3' => $size, 'is_active' => true]);
        }

        // ---------- Nachschlagen ----------
        $grube = fn (string $name) => DisposalSite::where('name', $name)->value('id');
        $einstufung = fn (string $name) => Classification::where('name', $name)->value('id');
        $avv = fn (string $code) => WasteCode::where('code', $code)->value('id');

        // ---------- Chargen ----------
        $charges = [
            ['0144', $rottal, 'Bodenaushub, unbeprobt', '17 05 04', 380, 't', false, $grube('Grube Linden'), null, ChargeStatus::Running, $weekDate(-1), [DocumentCategory::Ve]],
            ['0142', $kirchfeld, 'Humus / Überdeckmaterial', '17 05 04', 1000, 'm3', true, $grube('Grube Rauscheröd'), 'Z0', ChargeStatus::Announced, $weekDate(1), [DocumentCategory::Ve]],
            ['0141', $kirchfeld, 'Bodenaushub Z1.1', '17 05 04', 900, 't', true, $grube('Grube Linden'), 'Z1.1', ChargeStatus::Ordered, null, [DocumentCategory::Analysis, DocumentCategory::Characterization, DocumentCategory::Order, DocumentCategory::Offer]],
            ['0139', $kanal, 'Boden, belastet (PAK)', '17 05 03', 45, 't', true, $deponie->id, null, ChargeStatus::Released, $weekDate(2), []],
            ['0137', $efh, 'Bodenaushub', '17 05 04', 300, 'm3', true, $grube('Grube Schwiewag'), 'Z0', ChargeStatus::Offered, null, [DocumentCategory::Offer]],
            ['0135', $brecher, 'Gemischte Bauabfälle', null, null, null, false, $sortier->id, null, ChargeStatus::Running, $weekDate(0), []],
            ['0131', $rottal, 'Bodenaushub Z1.1', '17 05 04', 250, 'm3', true, $grube('Grube Rauscheröd'), 'Z1.1', ChargeStatus::Ordered, null, [DocumentCategory::Ve]],
            ['0128', $garage, 'Asbestzement-Platten', null, 2, 't', true, null, null, ChargeStatus::Sampling, null, []],
            ['0119', $radweg, 'Bodenaushub', '17 05 04', 2400, 'm3', true, $grube('Grube Rauscheröd'), 'Z0', ChargeStatus::NotOrdered, null, [DocumentCategory::Offer]],
            ['0117', $bauhof, 'Gemischte Bauabfälle', null, null, null, false, $sortier->id, null, ChargeStatus::Disposed, $today, []],
            ['0104', $amBach, 'Oberboden', '17 05 04', 812, 'm3', false, $grube('Grube Schwiewag'), 'Z0', ChargeStatus::Completed, $weekDate(-3), [DocumentCategory::Ve, DocumentCategory::Order]],
        ];

        $created = [];
        foreach ($charges as [$no, $cSite, $material, $code, $qty, $unit, $approx, $target, $class, $status, $date, $docs]) {
            $charge = self::demo(new Charge, [
                'number' => 'DEMO-'.$no,
                'construction_site_id' => $cSite->id,
                'material' => $material,
                'waste_code_id' => $code ? $avv($code) : null,
                'classification_id' => $class ? $einstufung($class) : null,
                'quantity' => $qty, 'quantity_unit' => $unit, 'quantity_approx' => $approx,
                'disposal_site_id' => $target,
                'scheduled_date' => $date, 'scheduled_is_week' => $date !== null && ! $status->isArchived(),
                'status' => $status,
            ]);
            $charge->events()->create(['type' => 'system', 'title' => 'Charge angelegt (Demodaten)', 'occurred_at' => now()->subDays(20)]);
            foreach ($docs as $category) {
                self::demoDocument($charge, $category);
            }
            $created[$no] = $charge;
        }

        // Besonderheiten aus dem Entwurf
        $c141 = $created['0141'];
        $c141->forceFill([
            'contact_id' => $maier->id,
            'sampling_by' => 'Ing.-Büro Muster (erfunden)',
            'sampling_date' => $today->copy()->subDays(16),
            'driver_notes' => "Zufahrt über den Kirchfeldweg.\nVor dem Abkippen an der Waage melden, Eingangskontrolle abwarten.",
        ])->save();
        $c141->events()->createMany([
            ['type' => 'status', 'data' => ['from' => 'offered', 'to' => 'ordered'], 'occurred_at' => $today->copy()->subDays(5)->setTime(9, 12)],
            ['type' => 'phone', 'title' => 'Auftrag', 'body' => 'Bauleiter angerufen: Auftrag kommt per Mail, Zufahrt über Kirchfeldweg.', 'data' => ['partner' => 'Hr. Maier'], 'occurred_at' => $today->copy()->subDays(5)->setTime(10, 30)],
            ['type' => 'email', 'title' => 'AW: Entsorgung Bodenaushub Kirchfeld', 'body' => 'Abfuhr ab KW '.$weekDate(2)->isoWeek().' möglich, VE folgt.', 'data' => ['from' => 'Hr. Maier'], 'occurred_at' => $today->copy()->subDays(4)->setTime(15, 58)],
        ]);
        $created['0139']->forceFill(['disposal_proof_number' => 'DEMO-ENA-0001', 'execution_type' => 'leistung'])->save();
        $c141->forceFill(['execution_type' => 'regie'])->save();
        $created['0142']->forceFill(['execution_type' => 'festpreis', 'greenfield' => true])->save();
        $created['0137']->forceFill(['greenfield' => true])->save();
        $created['0144']->forceFill(['execution_type' => 'leistung'])->save();
        // Ab "Freigegeben" muss die Ausführung feststehen
        foreach (['0135', '0117', '0104'] as $no) {
            $created[$no]->forceFill(['execution_type' => 'regie'])->save();
        }
        $created['0131']->forceFill(['execution_type' => 'festpreis'])->save();
        $created['0137']->forceFill(['follow_up_date' => $today])->save();
        $created['0119']->forceFill(['not_ordered_reason' => 'zu teuer'])->save();

        // Container-Belegungen (nur an Demo-Containern, echte Container bleiben unberührt)
        foreach (['07', '12', '23'] as $number) {
            $created['0135']->locations()->create(['type' => LocationType::Container, 'container_id' => $containers[$number]->id]);
            if ($containers[$number]->is_demo) {
                $containers[$number]->occupancies()->create(['charge_id' => $created['0135']->id, 'location' => 'Werk Rauscheröd, Brecheranlage', 'started_at' => $today->copy()->subDays(11)]);
                $containers[$number]->forceFill(['status' => ContainerStatus::Occupied, 'location' => 'Werk Rauscheröd, Brecheranlage'])->save();
                $containers[$number]->events()->create(['type' => 'occupied', 'text' => 'belegt mit DEMO-0135 (Demo)', 'charge_id' => $created['0135']->id, 'occurred_at' => $today->copy()->subDays(11)]);
            }
        }
        if ($containers['09']->is_demo) {
            // Belegung ohne Charge: Büro muss zuordnen
            $containers['09']->occupancies()->create(['charge_id' => null, 'location' => 'Bauhof Ortenburg', 'started_at' => $today->copy()->subDays(1)]);
            $containers['09']->forceFill(['status' => ContainerStatus::Occupied, 'location' => 'Bauhof Ortenburg'])->save();
            $containers['09']->events()->create(['type' => 'occupied', 'text' => 'belegt – Charge unbekannt (Demo)', 'occurred_at' => $today->copy()->subDays(1)]);
        }
        $c141->locations()->create(['type' => LocationType::Site, 'description' => 'Kirchfeld']);

        // ---------- Sammelhaufwerke (Entwurf 5_Sammelhaufwerke.html), Nummern DEMO-NN ----------
        self::demo(new CollectionHeap, [
            'number' => 'DEMO-04', 'kind' => HeapKind::SmallDeliveries, 'status' => HeapStatus::Filling,
            'area' => 'Fläche Nord', 'quantity' => 640, 'quantity_as_of' => $today->copy()->subDays(5), 'started_on' => $today->copy()->subDays(83),
        ]);
        $h03 = self::demo(new CollectionHeap, [
            'number' => 'DEMO-03', 'kind' => HeapKind::SingleCharge, 'status' => HeapStatus::Sampled,
            'area' => 'Fläche Süd', 'quantity' => 380, 'started_on' => $today->copy()->subDays(20), 'closed_on' => $today->copy()->subDays(8),
            'sampling_by' => 'Labor Muster (erfunden)', 'sampling_date' => $today->copy()->subDays(6), 'charge_id' => $created['0144']->id,
        ]);
        $created['0144']->locations()->create(['type' => LocationType::Heap, 'collection_heap_id' => $h03->id]);
        $h02 = self::demo(new CollectionHeap, [
            'number' => 'DEMO-02', 'kind' => HeapKind::SmallDeliveries, 'status' => HeapStatus::Released,
            'area' => 'Fläche West', 'quantity' => 960, 'started_on' => $today->copy()->subDays(160), 'closed_on' => $today->copy()->subDays(41),
            'sampling_by' => 'Labor Muster (erfunden)', 'sampling_date' => $today->copy()->subDays(38),
            'result_classification_id' => $einstufung('Z1.1'), 'result_notes' => 'Z1.1 eingehalten (Demo).',
        ]);
        $path = 'dokumente/haufwerke/'.$h02->id.'/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, self::pdf('Demodokument: Pruefbericht Sammelhaufwerk DEMO-02'));
        $h02->documents()->create(['original_name' => 'Demo_Pruefbericht.pdf', 'path' => $path, 'mime_type' => 'application/pdf', 'size' => Storage::disk('local')->size($path)]);

        return count($created);
    }

    /** Alle Demodaten vollständig entfernen. Gibt die Anzahl entfernter Chargen zurück. */
    public static function remove(): int
    {
        AuditLog::$enabled = false;

        try {
            return DB::transaction(function () {
                foreach (CollectionHeap::withTrashed()->where('is_demo', true)->get() as $heap) {
                    TrashController::forceDeleteHeap($heap);
                }

                $charges = Charge::withTrashed()->where('is_demo', true)->get();
                foreach ($charges as $charge) {
                    TrashController::forceDeleteCharge($charge);
                }

                foreach (ConstructionSite::withTrashed()->where('is_demo', true)->get() as $site) {
                    if (! Charge::withTrashed()->where('construction_site_id', $site->id)->exists()) {
                        self::forgetAudit($site);
                        $site->forceDelete();
                    }
                }
                foreach (Customer::withTrashed()->where('is_demo', true)->get() as $customer) {
                    if (! ConstructionSite::withTrashed()->where('customer_id', $customer->id)->exists()
                        && ! Charge::withTrashed()->where('customer_id', $customer->id)->exists()) {
                        $customer->contacts()->withTrashed()->forceDelete();
                        self::forgetAudit($customer);
                        $customer->forceDelete();
                    }
                }
                foreach (Container::where('is_demo', true)->get() as $container) {
                    if (! ChargeLocation::where('container_id', $container->id)->exists()) {
                        self::forgetAudit($container);
                        $container->delete();
                    }
                }
                foreach (DisposalSite::withTrashed()->where('is_demo', true)->get() as $site) {
                    if (! Charge::withTrashed()->where('disposal_site_id', $site->id)->exists()) {
                        self::forgetAudit($site);
                        $site->forceDelete();
                    }
                }
                foreach (Operator::withTrashed()->where('is_demo', true)->get() as $operator) {
                    if (! DisposalSite::withTrashed()->where('operator_id', $operator->id)->exists()) {
                        self::forgetAudit($operator);
                        $operator->forceDelete();
                    }
                }

                return $charges->count();
            });
        } finally {
            AuditLog::$enabled = true;
        }
    }

    // ---------- Hilfen ----------

    /** Datensatz als Demo speichern (ohne Änderungsprotokoll) */
    private static function demo($model, array $attributes)
    {
        $model->forceFill($attributes + ['is_demo' => true])->save();

        return $model;
    }

    private static function forgetAudit($model): void
    {
        AuditLog::where('auditable_type', $model::class)->where('auditable_id', $model->id)->delete();
    }

    private static function demoDocument(Charge $charge, DocumentCategory $category): void
    {
        $name = 'Demo_'.Str::slug($category->label(), '_').'.pdf';
        $path = 'dokumente/'.$charge->id.'/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, self::pdf('Demodokument: '.$category->label().' - '.$charge->number));

        $charge->documents()->create([
            'category' => $category, 'original_name' => $name, 'path' => $path,
            'mime_type' => 'application/pdf', 'size' => Storage::disk('local')->size($path),
        ]);
    }

    /** Kleine, gültige PDF-Datei mit einer Textzeile (nur einfache Zeichen) */
    private static function pdf(string $text): string
    {
        $text = Str::ascii($text);
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 16 Tf 60 780 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 5 0 R /Resources << /Font << /F1 4 0 R >> >> >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
