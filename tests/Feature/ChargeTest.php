<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Enums\ExecutionType;
use App\Enums\LocationType;
use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\Classification;
use App\Models\ConstructionSite;
use App\Models\Container;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\User;
use App\Models\WasteCode;
use App\Services\ChargeRules;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Chargen und Fachregeln (Arbeitsanweisung Kap. 5 und 10).
 */
class ChargeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ConstructionSite $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create();

        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $this->site = ConstructionSite::create([
            'customer_id' => $customer->id, 'number' => '15957', 'name' => 'Baugebiet Kirchfeld', 'city' => 'Vilshofen',
        ]);
    }

    // ---------- Hilfen ----------

    private function grube(string $name): DisposalSite
    {
        return DisposalSite::where('name', $name)->firstOrFail();
    }

    private function einstufung(string $name): Classification
    {
        return Classification::where('name', $name)->firstOrFail();
    }

    private function avv(string $code): WasteCode
    {
        return WasteCode::where('code', $code)->firstOrFail();
    }

    private function charge(array $attributes = []): Charge
    {
        $this->actingAs($this->admin);

        return Charge::createWithNumber(array_merge([
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub',
            'waste_code_id' => $this->avv('17 05 04')->id,
            'quantity' => 600,
            'quantity_unit' => 't',
            'execution_type' => 'regie',
        ], $attributes));
    }

    private function addDocument(Charge $charge, DocumentCategory $category): void
    {
        $charge->documents()->create(['category' => $category, 'original_name' => 'test.pdf']);
    }

    private function setStatus(Charge $charge, ChargeStatus $status, array $extra = [])
    {
        return $this->actingAs($this->admin)
            ->from("/chargen/{$charge->id}")
            ->post("/chargen/{$charge->id}/status", ['status' => $status->value] + $extra);
    }

    // ---------- Nummer ----------

    public function test_charge_nummer_fortlaufend_pro_jahr(): void
    {
        Carbon::setTestNow('2026-11-23 10:00');

        $this->assertSame('CH-2026-0001', $this->charge()->number);
        $this->assertSame('CH-2026-0002', $this->charge()->number);

        Carbon::setTestNow('2027-01-02 10:00');
        $this->assertSame('CH-2027-0001', $this->charge()->number);

        Carbon::setTestNow();
    }

    public function test_charge_anlegen_ueber_formular(): void
    {
        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub Z1.1',
            'waste_code_id' => $this->avv('17 05 04')->id,
            'classification_id' => $this->einstufung('Z1.1')->id,
            'quantity' => '1.000',
            'quantity_unit' => 'm3',
            'quantity_approx' => '1',
            'disposal_site_id' => $this->grube('Grube Rauscheröd')->id,
            'scheduled_date' => '2026-11-25',
            'scheduled_is_week' => '1',
        ])->assertRedirect();

        $charge = Charge::firstOrFail();
        $this->assertSame(ChargeStatus::Arising, $charge->status);
        $this->assertSame('ca. 1.000 m³', $charge->quantityLabel());
        $this->assertSame('KW 48', $charge->scheduleLabel());
        $this->assertSame('Huber Tiefbau GmbH', $charge->customer->name);
        $this->assertSame('Charge angelegt', $charge->events()->first()->title);
    }

    // ---------- 5.2 Freigabe ----------

    public function test_grube_linden_ohne_ve_und_ohne_analytik_nicht_freigebbar(): void
    {
        $charge = $this->charge(['disposal_site_id' => $this->grube('Grube Linden')->id]);
        $charge->forceFill(['status' => ChargeStatus::Ordered])->save();

        $keys = array_column(ChargeRules::releaseProblems($charge), 'key');
        $this->assertSame(['ve', 'analysis'], $keys);

        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasErrors('status');
        $this->assertSame(ChargeStatus::Ordered, $charge->fresh()->status);

        // Auch spätere Status sind gesperrt
        $this->setStatus($charge, ChargeStatus::Running)->assertSessionHasErrors('status');
        $this->setStatus($charge, ChargeStatus::Completed)->assertSessionHasErrors('status');
    }

    public function test_grube_linden_nur_mit_ve_reicht_nicht(): void
    {
        $charge = $this->charge(['disposal_site_id' => $this->grube('Grube Linden')->id]);
        $this->addDocument($charge, DocumentCategory::Ve);

        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasErrors('status');
        $this->assertSame(['analysis'], array_column(ChargeRules::releaseProblems($charge->fresh()), 'key'));
    }

    public function test_grube_linden_mit_ve_und_analytik_freigebbar(): void
    {
        $charge = $this->charge(['disposal_site_id' => $this->grube('Grube Linden')->id]);
        $this->addDocument($charge, DocumentCategory::Ve);
        $this->addDocument($charge, DocumentCategory::Analysis);

        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasNoErrors();
        $this->assertSame(ChargeStatus::Released, $charge->fresh()->status);
    }

    public function test_ve_einer_anderen_charge_derselben_baustelle_zaehlt_nicht(): void
    {
        $other = $this->charge(['disposal_site_id' => $this->grube('Grube Rauscheröd')->id]);
        $this->addDocument($other, DocumentCategory::Ve);

        $charge = $this->charge(['disposal_site_id' => $this->grube('Grube Rauscheröd')->id]);

        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasErrors('status');
    }

    public function test_grube_rauscheroed_braucht_ve_aber_keine_analytik(): void
    {
        $charge = $this->charge(['disposal_site_id' => $this->grube('Grube Rauscheröd')->id]);
        $this->assertSame(['ve'], array_column(ChargeRules::releaseProblems($charge), 'key'));

        $this->addDocument($charge, DocumentCategory::Ve);
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasNoErrors();
    }

    public function test_fruehe_status_gehen_auch_ohne_unterlagen(): void
    {
        $charge = $this->charge(['disposal_site_id' => $this->grube('Grube Linden')->id]);

        $this->setStatus($charge, ChargeStatus::Offered)->assertSessionHasNoErrors();
        $this->setStatus($charge, ChargeStatus::Ordered)->assertSessionHasNoErrors();
        $this->assertSame(ChargeStatus::Ordered, $charge->fresh()->status);
    }

    // ---------- Gefährlicher Abfall ----------

    public function test_gefaehrlicher_avv_setzt_gefaehrlich_und_verlangt_nachweis_und_entsorger(): void
    {
        $charge = $this->charge(['waste_code_id' => $this->avv('17 05 03')->id]);

        $this->assertTrue($charge->isHazardous());
        $this->assertSame(['proof_number', 'disposer'], array_column(ChargeRules::releaseProblems($charge), 'key'));
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasErrors('status');

        // Fremdentsorger ohne VE-/Analytik-Pflicht anlegen und eintragen
        $deponie = DisposalSite::create(['name' => 'Deponie Test', 'unit_tonnes' => true]);
        $charge->update(['disposal_site_id' => $deponie->id]);
        $this->assertSame(['proof_number'], array_column(ChargeRules::releaseProblems($charge->fresh()), 'key'));

        $charge->update(['disposal_proof_number' => 'ENA-123']);
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasNoErrors();
    }

    public function test_nicht_gefaehrlicher_avv(): void
    {
        $this->assertFalse($this->charge()->isHazardous());
    }

    // ---------- 5.4 Einstufung ----------

    public function test_z11_material_mit_ziel_rauscheroed_zeigt_warnung(): void
    {
        $charge = $this->charge([
            'classification_id' => $this->einstufung('Z1.1')->id,
            'disposal_site_id' => $this->grube('Grube Rauscheröd')->id,
        ]);

        $this->assertTrue(ChargeRules::classificationTooHigh($charge));
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertSee('Einstufung passt nicht zum Ziel');
        $this->actingAs($this->admin)->get('/')->assertSee('Einstufung passt nicht zum Ziel');
    }

    public function test_z11_material_mit_ziel_linden_passt(): void
    {
        $charge = $this->charge([
            'classification_id' => $this->einstufung('Z1.1')->id,
            'disposal_site_id' => $this->grube('Grube Linden')->id,
        ]);

        $this->assertFalse(ChargeRules::classificationTooHigh($charge));
    }

    public function test_einstufungs_warnung_blockiert_die_freigabe_nicht(): void
    {
        $charge = $this->charge([
            'classification_id' => $this->einstufung('Z2')->id,
            'disposal_site_id' => $this->grube('Grube Rauscheröd')->id,
        ]);
        $this->addDocument($charge, DocumentCategory::Ve);

        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasNoErrors();
    }

    // ---------- Nur Tonnen bei Grube Linden ----------

    public function test_grube_linden_nimmt_nur_tonnen(): void
    {
        $data = [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub',
            'quantity' => '600',
            'disposal_site_id' => $this->grube('Grube Linden')->id,
        ];

        $this->actingAs($this->admin)->post('/chargen', $data + ['quantity_unit' => 'm3'])
            ->assertSessionHasErrors('quantity_unit');
        $this->assertSame(0, Charge::count());

        $this->actingAs($this->admin)->post('/chargen', $data + ['quantity_unit' => 't'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Charge::count());

        // Rauscheröd nimmt auch m³
        $this->actingAs($this->admin)->post('/chargen', ['disposal_site_id' => $this->grube('Grube Rauscheröd')->id, 'quantity_unit' => 'm3'] + $data)
            ->assertSessionHasNoErrors();
    }

    // ---------- 5.1 Status und Verlauf ----------

    public function test_statuswechsel_wird_im_verlauf_protokolliert(): void
    {
        $charge = $this->charge();

        $this->setStatus($charge, ChargeStatus::Offered);

        $event = $charge->events()->where('type', 'status')->firstOrFail();
        $this->assertSame(['from' => 'arising', 'to' => 'offered', 'reason' => null], $event->data);
        $this->assertSame($this->admin->id, $event->user_id);
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertSee('Angebot an Kunde');
    }

    // ---------- Ablauf (Mike, 24.11.2026) ----------

    public function test_ablauf_in_zeitlicher_reihenfolge(): void
    {
        $this->assertSame([
            'Anfall', 'Probenahme', 'Probenahme erfolgt', 'Deklaration', 'Anfrage Entsorger', 'Angebot Entsorger', 'Angebot an Kunde',
            'Beauftragt', 'Freigegeben', 'Angekündigt', 'Läuft', 'Entsorgt', 'Abgerechnet', 'Abgeschlossen',
        ], array_map(fn (ChargeStatus $s) => $s->label(), ChargeStatus::flow()));

        // Dokumente in derselben Reihenfolge
        $this->assertSame([
            'Deklaration / Analytik', 'Kosten Deklaration / Analytik', 'Grundlegende Charakterisierung', 'Anfrage (an Entsorger)',
            'Angebot Entsorger', 'Angebot an Kunde', 'Auftrag / Unterlagen', 'VE (Verantwortliche Erklärung)',
            'Entsorgungsnachweis', 'Rechnung', 'Foto', 'Sonstiges',
        ], array_values(DocumentCategory::options()));
    }

    public function test_probenahme_erfolgt_und_wiedervorlage_optional(): void
    {
        $charge = $this->charge();
        $this->setStatus($charge, ChargeStatus::Sampled)->assertSessionHasNoErrors();
        $this->assertSame('Probenahme erfolgt', $charge->fresh()->status->label());

        // Das Formular "Neue Charge" schlägt kein Datum mehr vor (Mike, 03.12.2026)
        Carbon::setTestNow('2026-11-24 09:00');
        // Seit 10.12.2026 steht die Wiedervorlage nur noch unter „Bearbeiten“ (kurzes Anlege-Formular)
        $this->actingAs($this->admin)->get('/chargen/create')->assertOk()
            ->assertDontSee('Wiedervorlage (optional)')->assertDontSee('value="2026-12-08"', false);
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/edit")->assertOk()->assertSee('Wiedervorlage (optional)');
        Carbon::setTestNow();
    }

    public function test_deklaration_vom_kunden_startet_bei_anfrage_entsorger(): void
    {
        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub',
            'start_status' => 'request',
        ])->assertSessionHasNoErrors();

        $this->assertSame(ChargeStatus::Request, Charge::firstOrFail()->status);

        // Andere Start-Status sind nicht erlaubt
        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id, 'material' => 'X', 'start_status' => 'released',
        ])->assertSessionHasErrors('start_status');
    }

    public function test_gruene_wiese_nur_mit_z0(): void
    {
        $data = ['construction_site_id' => $this->site->id, 'material' => 'Oberboden', 'greenfield' => '1'];

        $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung('Z1.1')->id])
            ->assertSessionHasErrors('greenfield');
        $this->actingAs($this->admin)->post('/chargen', $data)->assertSessionHasErrors('greenfield');

        $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung('Z0')->id])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Charge::firstOrFail()->greenfield);
    }

    public function test_gruene_wiese_ueberspringt_probenahme_und_deklaration(): void
    {
        $charge = $this->charge(['greenfield' => true, 'classification_id' => $this->einstufung('Z0')->id]);

        $this->setStatus($charge, ChargeStatus::Sampling)->assertSessionHasErrors('status');
        $this->setStatus($charge, ChargeStatus::Sampled)->assertSessionHasErrors('status');
        $this->setStatus($charge, ChargeStatus::Declaration)->assertSessionHasErrors('status');
        $this->assertSame(ChargeStatus::Arising, $charge->fresh()->status);

        $this->setStatus($charge, ChargeStatus::Offered)->assertSessionHasNoErrors();
        $this->assertSame(ChargeStatus::Offered, $charge->fresh()->status);

        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")
            ->assertSee('Probenahme (entfällt)')->assertSee('entfällt – Z0 „grüne Wiese“', false);
    }

    // ---------- Eigene Grube, Charakterisierung, Überdeckung (Mike, 24.11.2026) ----------

    public function test_z0_und_z11_wir_sind_entsorger_entsorger_schritte_entfallen(): void
    {
        foreach (['Z0', 'Z1.1'] as $class) {
            $charge = $this->charge(['classification_id' => $this->einstufung($class)->id]);
            $this->setStatus($charge, ChargeStatus::Request)->assertSessionHasErrors('status');
            $this->setStatus($charge, ChargeStatus::DisposerOffer)->assertSessionHasErrors('status');
            // Angebot an den Kunden gibt es weiterhin
            $this->setStatus($charge, ChargeStatus::Offered)->assertSessionHasNoErrors();
        }

        // Bei DK-Material gibt es Anfrage und Angebot des Entsorgers
        $dk = $this->charge(['classification_id' => $this->einstufung('DK I')->id]);
        $this->setStatus($dk, ChargeStatus::Request)->assertSessionHasNoErrors();
        $this->setStatus($dk, ChargeStatus::DisposerOffer)->assertSessionHasNoErrors();

        $z0 = $this->charge(['classification_id' => $this->einstufung('Z0')->id]);
        $this->actingAs($this->admin)->get("/chargen/{$z0->id}")
            ->assertSee('Anfrage Entsorger (entfällt)')->assertSee('entfällt – wir sind Entsorger (Z0)', false);
    }

    public function test_z0_mit_deklaration_vom_kunden_startet_beim_angebot_an_kunde(): void
    {
        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub',
            'classification_id' => $this->einstufung('Z0')->id,
            'start_status' => 'request',
        ])->assertSessionHasNoErrors();

        $this->assertSame(ChargeStatus::Offered, Charge::firstOrFail()->status);
    }

    public function test_z0_und_z11_nur_eigene_grube_als_ziel(): void
    {
        $fremd = DisposalSite::create(['name' => 'Fremde Deponie', 'requires_ve' => false, 'unit_tonnes' => true, 'unit_cubic_meters' => true]);
        $data = ['construction_site_id' => $this->site->id, 'material' => 'Bodenaushub', 'quantity' => 10, 'quantity_unit' => 't'];

        foreach (['Z0', 'Z1.1'] as $class) {
            $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung($class)->id, 'disposal_site_id' => $fremd->id])
                ->assertSessionHasErrors('disposal_site_id');
        }
        $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung('Z1.1')->id, 'disposal_site_id' => $this->grube('Grube Linden')->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung('DK I')->id, 'disposal_site_id' => $fremd->id])
            ->assertSessionHasNoErrors();
    }

    public function test_humus_ins_humuslager_ohne_ve_freigebbar(): void
    {
        $charge = $this->charge([
            'material' => 'Humus',
            'classification_id' => $this->einstufung('Z0')->id,
            'disposal_site_id' => $this->grube('Humuslager Kieswerk')->id,
        ]);

        $this->assertSame([], ChargeRules::releaseProblems($charge));
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasNoErrors();
    }

    public function test_charakterisierung_nur_bei_dk(): void
    {
        $z = $this->charge(['classification_id' => $this->einstufung('Z1.1')->id]);
        $dk = $this->charge(['classification_id' => $this->einstufung('DK 0')->id]);

        $this->assertFalse($z->needsCharacterization());
        $this->assertTrue($dk->needsCharacterization());
        // Steht (noch ohne Datei) in der Zeile „Noch nicht vorhanden: …“ unter Dokumente
        $offen = fn (Charge $c) => preg_match('/Noch nicht vorhanden: ([^<]*)/', $this->actingAs($this->admin)->get("/chargen/{$c->id}")->getContent(), $m) ? $m[1] : '';
        $this->assertStringNotContainsString('Grundlegende Charakterisierung', $offen($z));
        $this->assertStringContainsString('Grundlegende Charakterisierung', $offen($dk));

        // Nur Anzeige, keine Sperre
        $this->assertNotContains('characterization', array_column(ChargeRules::releaseProblems($dk), 'key'));
    }

    public function test_ueberdeckungsmaterial_nur_z0_oder_z11(): void
    {
        $data = ['construction_site_id' => $this->site->id, 'material' => 'Überdeckungsmaterial'];

        $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung('Z1.2')->id])
            ->assertSessionHasErrors('classification_id');
        $this->actingAs($this->admin)->post('/chargen', $data + ['classification_id' => $this->einstufung('Z1.1')->id])
            ->assertSessionHasNoErrors();
    }

    public function test_gruene_wiese_bei_linden_analytik_bleibt_pflicht(): void
    {
        $charge = $this->charge([
            'greenfield' => true,
            'classification_id' => $this->einstufung('Z0')->id,
            'disposal_site_id' => $this->grube('Grube Linden')->id,
        ]);
        $this->addDocument($charge, DocumentCategory::Ve);

        $this->assertContains('analysis', array_column(ChargeRules::releaseProblems($charge->fresh()), 'key'));
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasErrors('status');
    }

    public function test_abgerechnet_kommt_vor_abgeschlossen_und_ist_noch_offen(): void
    {
        $this->assertTrue(ChargeStatus::Invoiced->step() > ChargeStatus::Disposed->step());
        $this->assertTrue(ChargeStatus::Invoiced->step() < ChargeStatus::Completed->step());
        $this->assertFalse(ChargeStatus::Invoiced->isArchived());
        $this->assertFalse(ChargeStatus::Invoiced->occupiesContainers());
        $this->assertTrue(ChargeStatus::Invoiced->needsRelease());
    }

    public function test_nicht_beauftragt_mit_grund_und_reaktivieren(): void
    {
        $charge = $this->charge();
        $this->setStatus($charge, ChargeStatus::Offered);
        $this->setStatus($charge, ChargeStatus::NotOrdered, ['not_ordered_reason' => 'zu teuer']);

        $charge->refresh();
        $this->assertSame(ChargeStatus::NotOrdered, $charge->status);
        $this->assertSame('zu teuer', $charge->not_ordered_reason);

        // Steht im Archiv, nicht bei "Offen"
        $this->actingAs($this->admin)->get('/?filter=archiv')->assertSee($charge->number);
        $this->actingAs($this->admin)->get('/?filter=offen')->assertDontSee($charge->number);

        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/reaktivieren")->assertRedirect();
        $charge->refresh();
        $this->assertSame(ChargeStatus::Offered, $charge->status, 'zurück auf den Status davor');
        $this->assertNull($charge->not_ordered_reason);
    }

    // ---------- 5.5 Lagerorte ----------

    public function test_container_an_anderer_offener_charge_wird_gesperrt(): void
    {
        // Seit 24.11.2026 Sperre statt Warnung (Mike): ein Container kann nicht doppelt belegt werden
        $container = Container::create(['number' => '07', 'size_m3' => 20]);
        $first = $this->charge();
        $second = $this->charge();

        $this->actingAs($this->admin)->post("/chargen/{$first->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id]);
        $this->actingAs($this->admin)->post("/chargen/{$second->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id])
            ->assertSessionHasErrors('container_id');
        $this->assertSame([], $second->fresh()->containerIds());

        // Alte Einträge (vor dem Abgleich) zeigen weiterhin die Warnung
        $second->locations()->create(['type' => LocationType::Container, 'container_id' => $container->id]);
        $this->assertSame(['07' => [$first->number]], ChargeRules::containerConflicts($second->fresh()));
        $this->actingAs($this->admin)->get("/chargen/{$second->id}")->assertSee('Container 07 hängt auch an einer anderen offenen Charge');

        // Ist die erste Charge entsorgt, gibt es keinen Konflikt mehr
        $first->forceFill(['status' => ChargeStatus::Disposed])->save();
        $this->assertSame([], ChargeRules::containerConflicts($second->fresh()));
    }

    public function test_mehrere_lagerorte_und_entfernen(): void
    {
        $charge = $this->charge();
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'site', 'description' => 'Kirchfeld']);
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'area', 'description' => 'Halle 2']);

        $this->assertSame(2, $charge->locations()->count());
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertSee('Baustelle extern · Kirchfeld');

        $location = $charge->locations()->first();
        $this->actingAs($this->admin)->delete("/chargen/{$charge->id}/lagerorte/{$location->id}");
        $this->assertSame(1, $charge->locations()->count());
    }

    // ---------- Containernummern auf dem Steckbrief (Mike, 10.12.2026) ----------

    public function test_steckbrief_zeigt_containernummern(): void
    {
        $charge = $this->charge();
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/steckbrief")
            ->assertViewHas('data', fn ($d) => $d['container'] === []);

        $c12 = Container::create(['number' => '12', 'size_m3' => 10]);
        $c12->forceFill(['location' => 'Baustelle Kirchfeld, Einfahrt Nord'])->save();
        $c7 = Container::create(['number' => '7']);
        $charge->locations()->create(['type' => LocationType::Container, 'container_id' => $c12->id]);
        $charge->locations()->create(['type' => LocationType::Container, 'container_id' => $c7->id]);
        $charge->locations()->create(['type' => LocationType::Site, 'description' => 'am Rand']);

        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/steckbrief")
            ->assertViewHas('data', fn ($d) => $d['container'] === [
                ['nummer' => '7', 'standort' => null],
                ['nummer' => '12', 'standort' => 'Baustelle Kirchfeld, Einfahrt Nord'],
            ]);
    }

    // ---------- Ausführung: Regie / Leistung / Festpreis ----------

    public function test_ausfuehrung_speichern_anzeigen_und_auf_steckbrief(): void
    {
        $charge = $this->charge(['execution_type' => null]);
        $data = [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub',
            'execution_type' => 'regie',
        ];

        $this->actingAs($this->admin)->put("/chargen/{$charge->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame(ExecutionType::Regie, $charge->fresh()->execution_type);

        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertSee('auf Regie');
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/steckbrief")->assertViewHas('data', fn ($d) => $d['ausfuehrung'] === 'auf Regie');
        $this->assertSame(['Ausführung', '–', 'auf Regie'], AuditLog::where('event', 'updated')->latest('id')->first()->changes['execution_type']);

        // "noch offen" (leer) ist beim Speichern erlaubt, Unsinn nicht
        $this->actingAs($this->admin)->put("/chargen/{$charge->id}", ['execution_type' => ''] + $data)->assertSessionHasNoErrors();
        $this->assertNull($charge->fresh()->execution_type);
        $this->actingAs($this->admin)->put("/chargen/{$charge->id}", ['execution_type' => 'gratis'] + $data)->assertSessionHasErrors('execution_type');
    }

    public function test_ohne_ausfuehrung_keine_freigabe(): void
    {
        // Ziel ohne VE-/Analytik-Pflicht, damit nur die Ausführung fehlt
        $deponie = DisposalSite::create(['name' => 'Deponie Test', 'unit_tonnes' => true]);
        $charge = $this->charge(['disposal_site_id' => $deponie->id, 'execution_type' => null]);

        $this->assertSame(['execution'], array_column(ChargeRules::releaseProblems($charge), 'key'));
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasErrors('status');
        $this->assertStringContainsString('Ausführung fehlt', session('errors')->first('status'));

        // Bei "Anfrage" noch kein roter Hinweis, ab "Beauftragt" schon
        $this->assertSame([], ChargeRules::visibleProblems($charge));
        $this->setStatus($charge, ChargeStatus::Ordered)->assertSessionHasNoErrors();
        $this->assertSame(['execution'], array_column(ChargeRules::visibleProblems($charge->fresh()), 'key'));
        $this->actingAs($this->admin)->get('/')->assertSee('Ausführung fehlt');

        $charge->update(['execution_type' => 'festpreis']);
        $this->setStatus($charge, ChargeStatus::Released)->assertSessionHasNoErrors();
        $this->assertSame(ChargeStatus::Released, $charge->fresh()->status);
    }

    // ---------- Anzeige: erst Name, dann #Nummer (Vorgabe Mike) ----------

    public function test_name_steht_immer_vor_der_nummer(): void
    {
        $charge = $this->charge();
        $reader = User::factory()->readOnly()->create();

        $this->assertSame('Huber Tiefbau GmbH #100850', $this->site->customer->nameWithNumber());
        $this->assertSame('Baugebiet Kirchfeld #15957', $this->site->nameWithNumber());

        foreach (['/', "/chargen/{$charge->id}", '/kunden', '/baustellen', "/kunden/{$this->site->customer_id}"] as $url) {
            $html = $this->actingAs($reader)->get($url)->assertOk()->getContent();
            $this->assertLessThan(strpos($html, '#100850'), strpos($html, 'Huber Tiefbau GmbH'), "Kundenname vor Nummer: {$url}");
        }
        foreach (['/', "/chargen/{$charge->id}", '/baustellen'] as $url) {
            $html = $this->actingAs($reader)->get($url)->getContent();
            $this->assertLessThan(strpos($html, '#15957'), strpos($html, 'Baugebiet Kirchfeld'), "Baustelle vor Nummer: {$url}");
        }
        $this->actingAs($this->admin)->get('/chargen/create')->assertSee('Baugebiet Kirchfeld #15957 — Huber Tiefbau GmbH #100850');
    }

    // ---------- Suche und Liste ----------

    public function test_suche_findet_charge_ueber_raute_nummer_kunde_und_material(): void
    {
        $charge = $this->charge(['material' => 'Humus / Überdeckmaterial']);
        $reader = User::factory()->readOnly()->create();

        foreach (['%2315957', '%23100850', 'Huber', 'Humus', '17 05 04', $charge->number] as $q) {
            $this->actingAs($reader)->get('/?q='.$q)->assertSee($charge->number);
        }
        $this->actingAs($reader)->get('/?q=Gibtsnicht')->assertDontSee($charge->number);
    }

    // ---------- Rechte ----------

    public function test_nur_lesen_sieht_chargen_aendert_aber_nichts(): void
    {
        $charge = $this->charge();
        $reader = User::factory()->readOnly()->create();

        $this->actingAs($reader)->get("/chargen/{$charge->id}")->assertOk()->assertDontSee('Status speichern');
        $this->actingAs($reader)->get('/chargen/create')->assertForbidden();
        $this->actingAs($reader)->post('/chargen', ['material' => 'X'])->assertForbidden();
        $this->actingAs($reader)->get("/chargen/{$charge->id}/edit")->assertForbidden();
        $this->actingAs($reader)->put("/chargen/{$charge->id}", ['material' => 'X'])->assertForbidden();
        $this->actingAs($reader)->post("/chargen/{$charge->id}/status", ['status' => 'offered'])->assertForbidden();
        $this->actingAs($reader)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'area'])->assertForbidden();

        $this->assertSame(ChargeStatus::Arising, $charge->fresh()->status);
        $this->assertSame('Bodenaushub', $charge->fresh()->material);
    }

    public function test_fahrer_kommt_nicht_an_chargen(): void
    {
        $charge = $this->charge();
        $driver = User::factory()->driver()->create();

        $this->actingAs($driver)->get("/chargen/{$charge->id}")->assertForbidden();
        $this->actingAs($driver)->get('/')->assertRedirect('/fahrer');
    }

    public function test_formulare_oeffnen(): void
    {
        $charge = $this->charge();
        Container::create(['number' => '12']);

        $this->actingAs($this->admin)->get('/chargen/create')->assertOk()->assertSee('17 05 04');
        $this->actingAs($this->admin)->get('/chargen/create?baustelle='.$this->site->id)->assertOk();
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/edit")->assertOk();
        $this->actingAs($this->admin)->get('/container')->assertOk()->assertSee('12');
        $this->actingAs($this->admin)->get('/container/create')->assertOk();
    }

    public function test_ansprechpartner_muss_zum_kunden_der_baustelle_gehoeren(): void
    {
        $fremd = Customer::create(['name' => 'Fremd'])->contacts()->create(['name' => 'Hr. Fremd']);

        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id,
            'contact_id' => $fremd->id,
            'material' => 'Bodenaushub',
        ])->assertSessionHasErrors('contact_id');

        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id,
            'commercial_contact_id' => $fremd->id,
            'material' => 'Bodenaushub',
        ])->assertSessionHasErrors('commercial_contact_id');
    }

    // ---------- Zwei Ansprechpartner (Mike, 10.12.2026) ----------

    public function test_kaufmaennischer_ansprechpartner_und_kontakt_vor_ort(): void
    {
        $kunde = $this->site->customer;
        $buero = $kunde->contacts()->create(['name' => 'Fr. Buchner', 'function' => 'Buchhaltung', 'phone' => '0851 1111']);
        $polier = $kunde->contacts()->create(['name' => 'Hr. Polier', 'function' => 'Polier', 'phone' => '0170 2222']);

        $this->actingAs($this->admin)->post('/chargen', [
            'construction_site_id' => $this->site->id,
            'commercial_contact_id' => $buero->id,
            'contact_id' => $polier->id,
            'material' => 'Bodenaushub',
        ])->assertSessionHasNoErrors();

        $charge = \App\Models\Charge::latest('id')->first();
        $this->assertSame($buero->id, $charge->commercial_contact_id);
        $this->assertSame($polier->id, $charge->contact_id);

        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertOk()
            ->assertSeeInOrder(['Kaufm. Ansprechpartner', 'Fr. Buchner (Buchhaltung)', 'Kontakt vor Ort', 'Hr. Polier (Polier)']);
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/edit")->assertOk()
            ->assertSee('Kaufmännischer Ansprechpartner')->assertSee('Kontakt vor Ort (Baustelle)');
    }

    // ---------- Charge ohne Baustelle (Mike, 27.11.2026) ----------

    public function test_charge_ohne_baustelle_nur_mit_kunde(): void
    {
        $privat = Customer::create(['number' => '200100', 'name' => 'Maier Privat', 'street' => 'Hauptstr. 5', 'zip' => '94496', 'city' => 'Ortenburg']);

        $this->actingAs($this->admin)->post('/chargen', [
            'customer_id' => $privat->id,
            'construction_site_id' => '',
            'material' => 'Bodenaushub Garten',
        ])->assertSessionHasNoErrors();

        $charge = Charge::firstOrFail();
        $this->assertNull($charge->construction_site_id);
        $this->assertSame($privat->id, $charge->customer_id);
        $this->assertSame('ohne Baustelle', $charge->siteLabel());
        $this->assertStringContainsString('Ortenburg', $charge->pickupAddress());

        $this->actingAs($this->admin)->get('/')->assertOk()->assertSee('ohne Baustelle')->assertSee('Maier Privat');
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}")->assertOk()->assertSee('ohne Baustelle');
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/edit")->assertOk();
        $this->actingAs($this->admin)->get("/chargen/{$charge->id}/steckbrief")->assertOk()
            ->assertViewHas('data', fn ($d) => str_contains($d['baustelleAdresse'], 'Ortenburg'));
        $this->actingAs($this->admin)->get("/kunden/{$privat->id}")->assertOk()->assertSee($charge->number);
        $this->actingAs($this->admin)->get('/chargen/create?kunde='.$privat->id)->assertOk();
    }

    public function test_kunde_wird_von_der_baustelle_uebernommen(): void
    {
        $charge = $this->charge();
        $this->assertSame($this->site->customer_id, $charge->customer_id);

        // Baustelle wechseln -> Kunde folgt
        $andere = ConstructionSite::create(['customer_id' => Customer::create(['name' => 'Anders'])->id, 'name' => 'Woanders']);
        $charge->update(['construction_site_id' => $andere->id]);
        $this->assertSame($andere->customer_id, $charge->fresh()->customer_id);
    }

    public function test_baustelle_muss_zum_kunden_gehoeren(): void
    {
        $fremd = Customer::create(['name' => 'Fremd']);

        $this->actingAs($this->admin)->post('/chargen', [
            'customer_id' => $fremd->id,
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub',
        ])->assertSessionHasErrors('construction_site_id');
        $this->assertSame(0, Charge::count());
    }

    public function test_kunde_mit_chargen_ohne_baustelle_nicht_loeschbar(): void
    {
        $privat = Customer::create(['name' => 'Maier Privat']);
        $this->actingAs($this->admin);
        Charge::createWithNumber(['customer_id' => $privat->id, 'material' => 'Boden']);

        $this->delete("/kunden/{$privat->id}")->assertSessionHasErrors('loeschen');
        $this->assertFalse($privat->fresh()->trashed());
    }

    public function test_fehlender_kunde_wird_aus_baustelle_ergaenzt(): void
    {
        $charge = $this->charge();
        \Illuminate\Support\Facades\DB::table('charges')->update(['customer_id' => null]); // wie aus einem alten Backup

        Charge::fillCustomerFromSite();

        $this->assertSame($this->site->customer_id, $charge->fresh()->customer_id);
    }

    public function test_papierkorb_zeigt_kunden_bei_charge_ohne_baustelle(): void
    {
        $privat = Customer::create(['name' => 'Maier Privat']);
        $this->actingAs($this->admin);
        Charge::createWithNumber(['customer_id' => $privat->id, 'material' => 'Boden'])->delete();

        $this->get('/papierkorb')->assertOk()->assertSee('Maier Privat');
    }
}
