<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Enums\HeapKind;
use App\Enums\HeapStatus;
use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\Classification;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\User;
use App\Models\WasteCode;
use App\Services\ChargeRules;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Sammelhaufwerke Grube Linden (Arbeitsanweisung Kap. 5.7, Stufe 2).
 */
class CollectionHeapTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ConstructionSite $site;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create();

        $customer = Customer::create(['number' => '100912', 'name' => 'Schmid Bau KG']);
        $this->site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '16021', 'name' => 'Gewerbegebiet Rottal-Süd']);
    }

    private function lindenCharge(array $attributes = []): Charge
    {
        $this->actingAs($this->admin);

        return Charge::createWithNumber($attributes + [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub, unbeprobt',
            'quantity' => 380, 'quantity_unit' => 't',
            'disposal_site_id' => DisposalSite::where('name', 'Grube Linden')->value('id'),
            'execution_type' => 'leistung',
        ]);
    }

    private function heap(array $attributes = []): CollectionHeap
    {
        $this->actingAs($this->admin);

        return CollectionHeap::createWithNumber($attributes + ['kind' => HeapKind::SmallDeliveries, 'quantity' => 640]);
    }

    private function einstufung(string $name): int
    {
        return Classification::where('name', $name)->value('id');
    }

    // ---------- Nummer ----------

    public function test_nummer_jjjj_nn_fortlaufend_pro_jahr(): void
    {
        Carbon::setTestNow('2026-11-24 10:00');
        $this->assertSame('2026-01', $this->heap()->number);
        $this->assertSame('2026-02', $this->heap()->number);

        Carbon::setTestNow('2027-01-03 10:00');
        $this->assertSame('2027-01', $this->heap()->number);
        Carbon::setTestNow();
    }

    public function test_anzeige_immer_mit_s_hw(): void
    {
        $heap = $this->heap();
        $this->assertSame('S-HW-'.$heap->number, $heap->code());
        $this->assertSame('Sammelhaufwerk S-HW-'.$heap->number, $heap->label());
        $this->actingAs($this->admin)->get('/sammelhaufwerke')->assertSee('S-HW-'.$heap->number);
    }

    public function test_nummer_von_hand_frei_und_eindeutig(): void
    {
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'small_deliveries', 'number' => 'Linden-Ost-3'])
            ->assertRedirect();
        $heap = CollectionHeap::where('number', 'Linden-Ost-3')->firstOrFail();
        $this->assertSame('S-HW-Linden-Ost-3', $heap->code());

        // Mitgetipptes "S-HW-" wird nicht doppelt gespeichert; gleiche Nummer ist nicht erlaubt
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'small_deliveries', 'number' => 's-hw-Linden-Ost-3'])
            ->assertSessionHasErrors('number');
        // Nummer im Papierkorb bleibt belegt
        $heap->delete();
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'small_deliveries', 'number' => 'Linden-Ost-3'])
            ->assertSessionHasErrors('number');
        // Unerlaubte Zeichen
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'small_deliveries', 'number' => '<b>x</b>'])
            ->assertSessionHasErrors('number');
        // Leer = automatisch
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'small_deliveries', 'number' => '']);
        $this->assertTrue(CollectionHeap::where('number', CollectionHeap::nextNumber())->doesntExist());
        $this->assertSame(1, CollectionHeap::where('number', 'like', now()->format('Y').'-%')->count());
    }

    public function test_nummer_beim_bearbeiten_aendern_oder_behalten(): void
    {
        $heap = $this->heap();
        $old = $heap->number;
        $this->actingAs($this->admin)->put("/sammelhaufwerke/{$heap->id}", ['kind' => 'small_deliveries', 'number' => ''])
            ->assertRedirect();
        $this->assertSame($old, $heap->fresh()->number);

        $this->actingAs($this->admin)->put("/sammelhaufwerke/{$heap->id}", ['kind' => 'small_deliveries', 'number' => 'S-HW-Nord 1'])
            ->assertRedirect();
        $this->assertSame('Nord 1', $heap->fresh()->number);
        // eigene Nummer erneut speichern ist kein Konflikt
        $this->actingAs($this->admin)->put("/sammelhaufwerke/{$heap->id}", ['kind' => 'small_deliveries', 'number' => 'Nord 1'])
            ->assertSessionHasNoErrors();
    }

    // ---------- Ausnahme Analytik (Kap. 5.2) ----------

    public function test_ausnahme_sammelhaufwerk_greift_sofort(): void
    {
        $charge = $this->lindenCharge();
        $charge->documents()->create(['category' => DocumentCategory::Ve, 'original_name' => 'VE.pdf']);
        $this->assertContains('analysis', array_column(ChargeRules::releaseProblems($charge->fresh()), 'key'));

        $heap = $this->heap();
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'heap', 'collection_heap_id' => $heap->id])
            ->assertSessionHasNoErrors();

        // Zuordnung reicht – Freigabe sofort möglich (Mike, 24.11.2026)
        $this->assertSame([], ChargeRules::releaseProblems($charge->fresh()));
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")
            ->assertSee('kommt über '.$heap->label())->assertDontSee('fehlt – Pflicht für Grube Linden');
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/status", ['status' => 'released'])->assertSessionHasNoErrors();
        $this->assertSame(ChargeStatus::Released, $charge->fresh()->status);

        // VE bleibt Pflicht – die Ausnahme gilt nur für die Analytik
        $other = $this->lindenCharge();
        $other->locations()->create(['type' => LocationType::Heap, 'collection_heap_id' => $heap->id]);
        $this->assertSame(['ve'], array_column(ChargeRules::releaseProblems($other->fresh()), 'key'));
    }

    public function test_abgelehntes_haufwerk_zaehlt_nicht_mehr(): void
    {
        $charge = $this->lindenCharge();
        $heap = $this->heap();
        $charge->locations()->create(['type' => LocationType::Heap, 'collection_heap_id' => $heap->id]);
        $this->assertTrue($charge->fresh()->isAssignedToCollectionHeap());

        $heap->forceFill(['status' => HeapStatus::Rejected])->save();
        $this->assertFalse($charge->fresh()->isAssignedToCollectionHeap());
    }

    public function test_abgeschlossenes_haufwerk_nicht_zuordenbar(): void
    {
        $charge = $this->lindenCharge();
        $heap = $this->heap();
        $heap->forceFill(['status' => HeapStatus::Released])->save();

        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'heap', 'collection_heap_id' => $heap->id])
            ->assertSessionHasErrors('collection_heap_id');
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'heap'])
            ->assertSessionHasErrors('collection_heap_id');
    }

    // ---------- Anlegen ----------

    public function test_kleinanlieferungen_anlegen(): void
    {
        $this->actingAs($this->admin)->post('/sammelhaufwerke', [
            'kind' => 'small_deliveries', 'area' => 'Fläche Nord', 'quantity' => '640,5', 'started_on' => '2026-09-02',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $heap = CollectionHeap::firstOrFail();
        $this->assertSame(HeapStatus::Filling, $heap->status);
        $this->assertSame('ca. 640,5 t', $heap->quantityLabel());
        $this->assertSame(64, $heap->fillPercent());
        $this->actingAs($this->admin)->get('/sammelhaufwerke')->assertOk()->assertSee($heap->number)->assertSee('In Befüllung');
    }

    public function test_einzelcharge_braucht_charge_und_bekommt_lagerort(): void
    {
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'single_charge'])->assertSessionHasErrors('charge_id');

        $charge = $this->lindenCharge();
        $this->actingAs($this->admin)->post('/sammelhaufwerke', ['kind' => 'single_charge', 'charge_id' => $charge->id, 'quantity' => 380])
            ->assertSessionHasNoErrors();

        $heap = CollectionHeap::firstOrFail();
        $this->assertSame($charge->id, $heap->charge_id);
        $this->assertTrue($charge->fresh()->isAssignedToCollectionHeap());
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertSee($heap->label());
        $this->actingAs($this->admin)->get("/sammelhaufwerke/{$heap->id}")->assertSee($charge->number)->assertSee('Gewerbegebiet Rottal-Süd #16021');
    }

    // ---------- Ablauf ----------

    public function test_ablauf_bis_freigabe(): void
    {
        $heap = $this->heap();

        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/status", ['status' => 'to_sample'])->assertSessionHasNoErrors();
        $this->assertSame(HeapStatus::ToSample, $heap->fresh()->status);
        $this->assertNotNull($heap->fresh()->closed_on);

        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/status", [
            'status' => 'sampled', 'sampling_by' => 'Labor X', 'sampling_date' => '2026-11-18',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Labor X', $heap->fresh()->sampling_by);

        // Freigabe ohne Prüfbericht geht nicht
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/freigeben", ['result_classification_id' => $this->einstufung('Z1.1')])
            ->assertSessionHasErrors('files');
        // ... und ohne Ergebnis auch nicht
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/freigeben", ['files' => [UploadedFile::fake()->create('Pruefbericht.pdf', 50, 'application/pdf')]])
            ->assertSessionHasErrors('result_classification_id');

        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/freigeben", [
            'files' => [UploadedFile::fake()->create('Pruefbericht.pdf', 50, 'application/pdf')],
            'result_classification_id' => $this->einstufung('Z1.1'),
            'result_notes' => 'eingehalten',
        ])->assertSessionHasNoErrors();

        $heap->refresh();
        $this->assertSame(HeapStatus::Released, $heap->status);
        $this->assertSame('Z1.1', $heap->resultClassification->name);
        $this->assertCount(1, $heap->documents);
        Storage::disk('local')->assertExists($heap->documents->first()->path);
        $this->assertFalse($heap->resultTooHigh());

        // Protokoll und Dokument für Büro lesbar
        $reader = User::factory()->readOnly()->create();
        $this->actingAs($reader)->get("/protokoll/sammelhaufwerk/{$heap->id}")->assertOk()->assertSee('Freigegeben zur Verfüllung');
        $this->actingAs($reader)->get("/haufwerk-dokumente/{$heap->documents->first()->id}")->assertOk();
    }

    public function test_ergebnis_ueber_annahmegrenze_warnt(): void
    {
        $heap = $this->heap(['result_classification_id' => $this->einstufung('Z2')]);
        $this->assertTrue($heap->fresh()->resultTooHigh());
        $this->actingAs($this->admin)->get("/sammelhaufwerke/{$heap->id}")->assertSee('Ergebnis liegt über der Annahmegrenze');
    }

    // ---------- Annahme verweigert + Folge-Charge ----------

    public function test_einzelcharge_abgelehnt_folge_charge_uebernimmt_kunde_baustelle_material(): void
    {
        $charge = $this->lindenCharge(['waste_code_id' => WasteCode::where('code', '17 05 04')->value('id')]);
        $heap = $this->heap(['kind' => HeapKind::SingleCharge, 'charge_id' => $charge->id, 'quantity' => 380]);
        $heap->forceFill(['status' => HeapStatus::Sampled])->save();

        // Folge-Charge erst nach "Annahme verweigert"
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/folge-charge")->assertStatus(400);

        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/ablehnen", ['result_classification_id' => $this->einstufung('Z2')])
            ->assertSessionHasNoErrors();
        $this->assertSame(HeapStatus::Rejected, $heap->fresh()->status);

        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/folge-charge")->assertRedirect();
        $followUp = Charge::where('id', '!=', $charge->id)->firstOrFail();

        $this->assertSame($charge->construction_site_id, $followUp->construction_site_id);
        $this->assertSame('Bodenaushub, unbeprobt', $followUp->material);
        $this->assertSame($charge->waste_code_id, $followUp->waste_code_id);
        $this->assertNull($followUp->disposal_site_id, 'Ziel offen');
        $this->assertSame(ChargeStatus::Request, $followUp->status);
        $this->assertSame('Z2', $followUp->classification->name);
        $this->assertSame($followUp->id, $heap->fresh()->follow_up_charge_id);

        // Zweimal klicken legt keine zweite an
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/folge-charge");
        $this->assertSame(2, Charge::count());
    }

    public function test_kleinanlieferungen_abgelehnt_folge_charge_intern(): void
    {
        $heap = $this->heap();
        $heap->forceFill(['status' => HeapStatus::ToSample])->save();
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/ablehnen", ['result_classification_id' => $this->einstufung('Z2')]);
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/folge-charge");

        $followUp = Charge::firstOrFail();
        $this->assertTrue($followUp->customer()->is_internal);
        $this->assertSame('ca. 640 t', $followUp->quantityLabel());
    }

    // ---------- Rechte, Papierkorb ----------

    public function test_nur_lesen_sieht_aber_aendert_nichts(): void
    {
        $heap = $this->heap();
        $reader = User::factory()->readOnly()->create();

        $this->actingAs($reader)->get('/sammelhaufwerke')->assertOk();
        $this->actingAs($reader)->get("/sammelhaufwerke/{$heap->id}")->assertOk()->assertDontSee('Abschließen → Zur Beprobung');
        $this->actingAs($reader)->get('/sammelhaufwerke/create')->assertForbidden();
        $this->actingAs($reader)->post("/sammelhaufwerke/{$heap->id}/status", ['status' => 'to_sample'])->assertForbidden();
        $this->actingAs($reader)->post("/sammelhaufwerke/{$heap->id}/ablehnen", [])->assertForbidden();
        $this->assertSame(HeapStatus::Filling, $heap->fresh()->status);

        $driver = User::factory()->driver()->create();
        $this->actingAs($driver)->get('/sammelhaufwerke')->assertForbidden();
    }

    public function test_papierkorb_nur_ohne_zugeordnete_chargen(): void
    {
        $heap = $this->heap();
        $charge = $this->lindenCharge();
        $charge->locations()->create(['type' => LocationType::Heap, 'collection_heap_id' => $heap->id]);

        $this->actingAs($this->admin)->delete("/sammelhaufwerke/{$heap->id}")->assertSessionHasErrors('loeschen');
        $this->assertFalse($heap->fresh()->trashed());

        $charge->locations()->delete();
        $this->actingAs($this->admin)->delete("/sammelhaufwerke/{$heap->id}");
        $this->assertTrue($heap->fresh()->trashed());

        $this->actingAs($this->admin)->get('/papierkorb')->assertSee($heap->label());
        $this->actingAs($this->admin)->post("/papierkorb/sammelhaufwerk/{$heap->id}/wiederherstellen");
        $this->assertFalse($heap->fresh()->trashed());
    }
}
