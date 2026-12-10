<?php

namespace Tests\Feature;

use App\Models\Classification;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Operator;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Stammdaten: Vorbelegung, #Nummern, Suche und Rechte.
 */
class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    // ---------- Vorbelegung ----------

    public function test_einstufungen_in_abgestimmter_reihenfolge(): void
    {
        $this->assertSame(
            ['Z0', 'Z1.1', 'Z1.2', 'Z2', 'DK 0', 'DK I', 'DK II', 'DK III'],
            Classification::soil()->ordered()->pluck('name')->all(),
        );
    }

    public function test_einstufung_ueber_der_grenze_wird_erkannt(): void
    {
        $z0 = Classification::where('name', 'Z0')->first();
        $z11 = Classification::where('name', 'Z1.1')->first();

        $this->assertTrue($z11->isAbove($z0));
        $this->assertFalse($z0->isAbove($z11));
        $this->assertFalse($z11->isAbove($z11));
    }

    public function test_drei_gruben_mit_den_richtigen_regeln(): void
    {
        $linden = DisposalSite::where('name', 'Grube Linden')->firstOrFail();
        $this->assertSame('Z1.1', $linden->maxClassification->name);
        $this->assertTrue($linden->requires_ve);
        $this->assertTrue($linden->requires_analysis);
        $this->assertTrue($linden->unit_tonnes);
        $this->assertFalse($linden->unit_cubic_meters, 'Grube Linden: nur Tonnen');

        foreach (['Grube Rauscheröd', 'Grube Schwiewag'] as $name) {
            $site = DisposalSite::where('name', $name)->firstOrFail();
            $this->assertSame('Z0', $site->maxClassification->name);
            $this->assertTrue($site->requires_ve);
            $this->assertFalse($site->requires_analysis);
            $this->assertTrue($site->unit_tonnes && $site->unit_cubic_meters);
            $this->assertNull($site->street, 'Adresse bleibt leer bis Mike sie nachträgt');
            $this->assertSame('Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH', $site->operator->name);
        }

        // Alle drei Gruben sind eigene (bei Z0/Z1.1 sind wir Entsorger)
        $this->assertSame(3, DisposalSite::where('name', 'like', 'Grube %')->where('is_own', true)->count());
    }

    public function test_humuslager_ohne_ve(): void
    {
        $humus = DisposalSite::where('name', 'Humuslager Kieswerk')->firstOrFail();
        $this->assertTrue($humus->is_own);
        $this->assertFalse($humus->requires_ve, 'Humus zum Wiederverkauf: keine VE');
        $this->assertFalse($humus->requires_analysis);
        $this->assertNull($humus->maxClassification);
    }

    public function test_vorbelegung_ueberschreibt_keine_aenderungen(): void
    {
        DisposalSite::where('name', 'Grube Linden')->update(['street' => 'Testweg 1']);

        $this->seed(MasterDataSeeder::class);

        $this->assertSame('Testweg 1', DisposalSite::where('name', 'Grube Linden')->value('street'));
        $this->assertSame(4, DisposalSite::count());
        $this->assertSame(1, Customer::where('is_internal', true)->count());
    }

    public function test_interner_kunde_ohne_nummer(): void
    {
        $intern = Customer::where('is_internal', true)->firstOrFail();
        $this->assertSame('Kieswerk Rauscheröd (intern)', $intern->name);
        $this->assertSame('intern', $intern->displayNumber());
    }

    // ---------- #Nummern ----------

    public function test_kundennummer_mit_raute_wird_ohne_gespeichert_und_mit_angezeigt(): void
    {
        $this->actingAs(User::factory()->create())->post('/kunden', [
            'number' => ' #100850 ',
            'name' => 'Huber Tiefbau GmbH',
        ])->assertRedirect();

        $customer = Customer::where('name', 'Huber Tiefbau GmbH')->firstOrFail();
        $this->assertSame('100850', $customer->number);
        $this->assertSame('#100850', $customer->displayNumber());

        $this->get('/kunden')->assertSee('#100850');
    }

    public function test_kundennummer_ist_eindeutig(): void
    {
        Customer::create(['number' => '100850', 'name' => 'Erster']);

        $this->actingAs(User::factory()->create())->post('/kunden', [
            'number' => '#100850',
            'name' => 'Zweiter',
        ])->assertSessionHasErrors('number');
    }

    public function test_baustellennummer_ist_eindeutig(): void
    {
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber']);
        ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);

        $this->actingAs(User::factory()->create())->post('/baustellen', [
            'customer_id' => $customer->id,
            'number' => '15957',
            'name' => 'Andere',
        ])->assertSessionHasErrors('number');
    }

    // ---------- Suche ----------

    public function test_suche_nach_raute_nummer_kundenname_und_ort(): void
    {
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Baugebiet Kirchfeld', 'city' => 'Vilshofen']);
        ConstructionSite::create(['customer_id' => Customer::create(['name' => 'Andere'])->id, 'name' => 'Ganz woanders']);

        $user = User::factory()->readOnly()->create();

        $this->actingAs($user)->get('/baustellen?q=%2315957')->assertSee('Baugebiet Kirchfeld')->assertDontSee('Ganz woanders');
        $this->actingAs($user)->get('/baustellen?q=Huber')->assertSee('Baugebiet Kirchfeld')->assertDontSee('Ganz woanders');
        $this->actingAs($user)->get('/baustellen?q=%23100850')->assertSee('Baugebiet Kirchfeld');
        $this->actingAs($user)->get('/baustellen?q=Vilshofen')->assertSee('Baugebiet Kirchfeld');
        $this->actingAs($user)->get('/kunden?q=%23100850')->assertSee('Huber Tiefbau GmbH')->assertDontSee('Andere');
    }

    // ---------- Ansprechpartner ----------

    public function test_ansprechpartner_hinzufuegen_und_entfernen(): void
    {
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber']);
        $admin = User::factory()->create();

        $this->actingAs($admin)->post("/kunden/{$customer->id}/ansprechpartner", [
            'name' => 'Hr. Maier',
            'function' => 'Bauleiter',
            'phone' => '0170 1234567',
        ])->assertRedirect("/kunden/{$customer->id}");

        $contact = $customer->contacts()->firstOrFail();
        $this->assertSame('Hr. Maier (Bauleiter)', $contact->label());
        $this->get("/kunden/{$customer->id}")->assertSee('Hr. Maier (Bauleiter)');

        $this->delete("/ansprechpartner/{$contact->id}")->assertRedirect();
        $this->assertSoftDeleted($contact);
    }

    // ---------- Entsorgungsstellen ----------

    public function test_betreiber_loeschen_nur_ohne_entsorgungsstellen(): void
    {
        $admin = User::factory()->create();
        $own = Operator::where('name', 'Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH')->firstOrFail();
        $unused = Operator::create(['name' => 'Alte Deponie GmbH']);

        $this->actingAs($admin)->get('/betreiber')->assertSee('nicht löschbar')->assertSee(route('betreiber.destroy', $unused));

        $this->actingAs($admin)->delete("/betreiber/{$own->id}")->assertSessionHasErrors('loeschen');
        $this->assertFalse($own->fresh()->trashed());

        $this->actingAs($admin)->delete("/betreiber/{$unused->id}")->assertSessionHasNoErrors();
        $this->assertTrue($unused->fresh()->trashed());
        $this->actingAs($admin)->get('/papierkorb')->assertSee('Alte Deponie GmbH');
        $this->actingAs($admin)->post("/papierkorb/betreiber/{$unused->id}/wiederherstellen");
        $this->assertFalse($unused->fresh()->trashed());

        // Nur Vollzugriff
        $this->actingAs(User::factory()->readOnly()->create())->delete("/betreiber/{$unused->id}")->assertForbidden();
    }

    public function test_entsorgungsstelle_braucht_mindestens_eine_einheit(): void
    {
        $this->actingAs(User::factory()->create())->post('/entsorgungsstellen', [
            'name' => 'Deponie Test',
            'unit_tonnes' => '0',
            'unit_cubic_meters' => '0',
        ])->assertSessionHasErrors('unit_tonnes');

        $this->assertDatabaseMissing('disposal_sites', ['name' => 'Deponie Test']);
    }

    /** Mike, 10.12.2026: Telefon der Annahme für den Fahrer */
    public function test_entsorgungsstelle_telefon_annahme(): void
    {
        $this->actingAs(User::factory()->create())->post('/entsorgungsstellen', [
            'name' => 'Deponie Test',
            'phone' => '08541 98765',
            'unit_tonnes' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('08541 98765', DisposalSite::where('name', 'Deponie Test')->value('phone'));
        $this->get('/entsorgungsstellen')->assertSee('Annahme:')->assertSee('tel:0854198765', false);
    }

    public function test_grubenadresse_nachtragen(): void
    {
        $linden = DisposalSite::where('name', 'Grube Linden')->firstOrFail();

        $this->actingAs(User::factory()->create())->put("/entsorgungsstellen/{$linden->id}", [
            'name' => 'Grube Linden',
            'type' => 'Verfüllung',
            'operator_id' => $linden->operator_id,
            'street' => 'Lindenweg 1',
            'zip' => '94496',
            'city' => 'Ortenburg',
            'max_classification_id' => $linden->max_classification_id,
            'requires_ve' => '1',
            'requires_analysis' => '1',
            'unit_tonnes' => '1',
            'unit_cubic_meters' => '0',
        ])->assertRedirect('/entsorgungsstellen');

        $linden->refresh();
        $this->assertSame('Lindenweg 1, 94496 Ortenburg', $linden->addressLine());
        $this->assertFalse($linden->unit_cubic_meters);
    }

    // ---------- Rechte ----------

    public function test_nur_lesen_sieht_stammdaten_aber_aendert_nichts(): void
    {
        $reader = User::factory()->readOnly()->create();
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber']);

        foreach (['/kunden', "/kunden/{$customer->id}", '/baustellen', '/entsorgungsstellen', '/betreiber', '/einstufungen', '/avv', '/verwaltung'] as $url) {
            $this->actingAs($reader)->get($url)->assertOk();
        }

        $this->actingAs($reader)->get('/kunden/create')->assertForbidden();
        $this->actingAs($reader)->post('/kunden', ['name' => 'Neu'])->assertForbidden();
        $this->actingAs($reader)->put("/kunden/{$customer->id}", ['name' => 'Geändert'])->assertForbidden();
        $this->actingAs($reader)->post("/kunden/{$customer->id}/ansprechpartner", ['name' => 'X'])->assertForbidden();
        $this->actingAs($reader)->post('/einstufungen', ['name' => 'Z9', 'rank' => 99])->assertForbidden();

        $this->assertSame('Huber', $customer->fresh()->name);
        $this->assertDatabaseMissing('classifications', ['name' => 'Z9']);

        // Keine Bearbeiten-Knöpfe für Nur lesen
        $this->actingAs($reader)->get("/kunden/{$customer->id}")->assertDontSee('Bearbeiten');
    }

    public function test_fahrer_kommt_nicht_an_stammdaten(): void
    {
        $driver = User::factory()->driver()->create();

        foreach (['/kunden', '/baustellen', '/entsorgungsstellen', '/einstufungen', '/avv', '/verwaltung'] as $url) {
            $this->actingAs($driver)->get($url)->assertForbidden();
        }
    }

    public function test_vollzugriff_kann_alle_formulare_oeffnen(): void
    {
        $admin = User::factory()->create();
        $customer = Customer::create(['name' => 'Huber']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'name' => 'Kirchfeld']);
        $disposal = DisposalSite::first();

        foreach ([
            '/kunden/create', "/kunden/{$customer->id}/edit", '/baustellen/create', "/baustellen/{$site->id}",
            "/baustellen/{$site->id}/edit", '/betreiber/create', "/betreiber/{$disposal->operator_id}/edit",
            '/entsorgungsstellen/create', "/entsorgungsstellen/{$disposal->id}/edit",
            '/einstufungen/create', '/einstufungen/'.Classification::first()->id.'/edit',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
