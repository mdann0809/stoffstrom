<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Enums\ContainerStatus;
use App\Enums\DocumentCategory;
use App\Enums\LocationType;
use App\Exceptions\ContainerOccupiedException;
use App\Models\Charge;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\Container;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\User;
use App\Services\ContainerService;
use App\Services\NotificationCenter;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Container und Fahrer-Ansicht (Kap. 6.4), automatisch "Entsorgt" und Benachrichtigungen (Kap. 5.8).
 */
class ContainerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $driver;

    private ConstructionSite $site;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Mike']);
        $this->driver = User::factory()->driver()->create(['name' => 'Andreas Weindl']);

        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $this->site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Baugebiet Kirchfeld']);
    }

    private function charge(ChargeStatus $status = ChargeStatus::Released, array $attributes = []): Charge
    {
        $this->actingAs($this->admin);
        $charge = Charge::createWithNumber($attributes + [
            'construction_site_id' => $this->site->id,
            'material' => 'Gemischte Bauabfälle',
            'execution_type' => 'regie',
        ]);
        $charge->forceFill(['status' => $status])->save();

        return $charge;
    }

    private function container(string $number = '07'): Container
    {
        return Container::create(['number' => $number, 'size_m3' => 20, 'is_active' => true]);
    }

    // ---------- Belegen ----------

    public function test_fahrer_belegt_container_mit_charge_und_foto(): void
    {
        $charge = $this->charge();
        $container = $this->container();

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", [
            'charge' => $charge->id,
            'location' => 'Baugebiet Kirchfeld',
            'photos' => [UploadedFile::fake()->image('inhalt.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect("/fahrer/container/{$container->id}");

        $container->refresh();
        $this->assertSame(ContainerStatus::Occupied, $container->status);
        $this->assertSame('Baugebiet Kirchfeld', $container->location);
        $this->assertSame($charge->id, $container->currentOccupancy->charge_id);
        $this->assertCount(1, $container->currentOccupancy->photos);
        Storage::disk('local')->assertExists($container->photos->first()->path);

        // Abgleich: Lagerort an der Charge, Verlauf mit Fahrername
        $this->assertSame([$container->id], $charge->fresh()->containerIds());
        $this->assertSame('Andreas Weindl', $container->events()->first()->user->name);

        // Erste Belegung bei "Freigegeben" -> automatisch "Läuft" (Mike, 24.11.2026)
        $this->assertSame(ChargeStatus::Running, $charge->fresh()->status);
    }

    public function test_beauftragte_charge_bleibt_beauftragt(): void
    {
        $charge = $this->charge(ChargeStatus::Ordered);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id])->assertSessionHasNoErrors();

        $this->assertSame(ChargeStatus::Ordered, $charge->fresh()->status);
    }

    public function test_fahrer_waehlt_nur_beauftragt_bis_laeuft(): void
    {
        $offered = $this->charge(ChargeStatus::Offered);
        $disposed = $this->charge(ChargeStatus::Disposed);
        $running = $this->charge(ChargeStatus::Running);
        $container = $this->container();

        $page = $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}/belegen")->assertOk();
        $page->assertSee($running->number)->assertDontSee($offered->number)->assertDontSee($disposed->number);

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $offered->id])
            ->assertSessionHasErrors('charge');
        $this->assertSame(ContainerStatus::Free, $container->fresh()->status);
    }

    public function test_charge_unbekannt_buero_bekommt_hinweis_und_ordnet_zu(): void
    {
        $container = $this->container('09');
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => 'unbekannt'])
            ->assertSessionHasNoErrors();

        $this->assertNull($container->fresh()->currentOccupancy->charge_id);
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
        $this->assertStringContainsString('Container 09 belegt ohne Charge', $this->admin->notifications->first()->data['title']);
        $this->assertSame(0, $this->driver->notifications()->count(), 'Fahrer bekommen keine Büro-Hinweise');

        $this->actingAs($this->admin)->get('/')->assertSee('Container ohne Charge');
        $this->actingAs($this->admin)->get('/container')->assertSee('Belegt ohne Charge – bitte zuordnen');

        $charge = $this->charge(ChargeStatus::Announced);
        $this->actingAs($this->admin)->post("/container/{$container->id}/zuordnen", ['charge_id' => $charge->id])->assertSessionHasNoErrors();

        $this->assertSame($charge->id, $container->fresh()->currentOccupancy->charge_id);
        $this->assertSame([$container->id], $charge->fresh()->containerIds());
        $this->assertSame(ChargeStatus::Running, $charge->fresh()->status);
        $this->actingAs($this->admin)->get('/')->assertDontSee('Container ohne Charge');
    }

    // ---------- Freigeben ----------

    public function test_letzter_container_frei_setzt_entsorgt_und_benachrichtigt(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $a = $this->container('07');
        $b = $this->container('12');
        foreach ([$a, $b] as $container) {
            $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);
        }

        $this->actingAs($this->driver)->post("/fahrer/container/{$a->id}/freigeben")
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'Container 12 noch belegt'));
        $this->assertSame(ContainerStatus::Free, $a->fresh()->status);
        $this->assertSame(ChargeStatus::Running, $charge->fresh()->status);
        $this->assertSame([$b->id], $charge->fresh()->containerIds());

        $this->actingAs($this->driver)->post("/fahrer/container/{$b->id}/freigeben")
            ->assertSessionHas('status', fn ($m) => str_contains($m, '„Entsorgt“'));
        $this->assertSame(ChargeStatus::Disposed, $charge->fresh()->status);
        $this->assertSame([], $charge->fresh()->containerIds());

        $notice = $this->admin->notifications()->first();
        $this->assertStringContainsString("Charge {$charge->number} automatisch", $notice->data['title']);
        $this->assertSame('info', $notice->data['kind']);
        $this->assertTrue($charge->events()->where('type', 'status')->where('title', 'like', 'Automatisch (letzter Container%')->exists());
    }

    public function test_entsorgt_auch_wenn_ve_fehlt_mit_warnung(): void
    {
        // Ziel Grube Linden: VE + Analytik fehlen (Mike: trotzdem "Entsorgt", Büro bekommt Warnung)
        $charge = $this->charge(ChargeStatus::Running, ['disposal_site_id' => DisposalSite::where('name', 'Grube Linden')->value('id'), 'quantity_unit' => 't']);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben");

        $this->assertSame(ChargeStatus::Disposed, $charge->fresh()->status);
        $notice = $this->admin->notifications()->first();
        $this->assertSame('warn', $notice->data['kind']);
        $this->assertStringContainsString('VE', $notice->data['text']);
    }

    public function test_abgerechnete_charge_bleibt_abgerechnet(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);
        $charge->forceFill(['status' => ChargeStatus::Invoiced])->save();

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben");
        $this->assertSame(ChargeStatus::Invoiced, $charge->fresh()->status);
    }

    public function test_entsorgt_im_buero_gibt_container_frei(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $a = $this->container('07');
        $b = $this->container('12');
        foreach ([$a, $b] as $container) {
            $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);
        }

        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/status", ['status' => ChargeStatus::Disposed->value])
            ->assertSessionHasNoErrors();

        $this->assertSame(ChargeStatus::Disposed, $charge->fresh()->status);
        foreach ([$a, $b] as $container) {
            $this->assertSame(ContainerStatus::Free, $container->fresh()->status);
            $this->assertNull($container->fresh()->currentOccupancy);
        }
        $this->assertSame([], $charge->fresh()->containerIds());
        $this->assertTrue($charge->events()->where('type', 'location')->where('body', 'like', 'Container 07, 12 freigegeben%')->exists());
    }

    public function test_letzter_container_frei_aber_haufwerk_bleibt_offen(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);
        $charge->locations()->create(['type' => LocationType::Area, 'description' => 'Haufwerk am Werkstor']);

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben")
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'sie bleibt offen'));
        $this->assertSame(ContainerStatus::Free, $container->fresh()->status);
        $this->assertSame(ChargeStatus::Running, $charge->fresh()->status);
    }

    // ---------- Beim Kunden, Standort, Notiz ----------

    public function test_beim_kunden_mit_notiz_und_zurueck(): void
    {
        $container = $this->container();

        // Freier Container: zwei gleichwertige Knöpfe oben (Mike, 24.11.2026)
        $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}")
            ->assertSeeInOrder(['Neue Belegung erfassen', 'Leer beim Kunden abstellen']);
        $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}/beim-kunden")->assertOk()->assertSee('Notiz (optional)');

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/beim-kunden", [
            'location' => 'Rottal-Süd', 'note' => 'geplant: Bauschutt, Abholung KW 49',
        ])->assertSessionHasNoErrors();
        $container->refresh();
        $this->assertSame(ContainerStatus::AtCustomer, $container->status);
        $this->assertSame('Rottal-Süd', $container->location);
        $this->assertSame('geplant: Bauschutt, Abholung KW 49', $container->status_note);
        $this->assertStringContainsString('geplant: Bauschutt', $container->events()->first()->text);

        $this->actingAs($this->driver)->get('/fahrer')->assertSee('geplant: Bauschutt, Abholung KW 49');
        $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}")
            ->assertSeeInOrder(['Neue Belegung erfassen', 'Leer zurückgeholt']);

        // vom Kunden aus direkt belegen – neue Notiz ersetzt die alte
        $charge = $this->charge(ChargeStatus::Running);
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id, 'note' => 'halb voll']);
        $this->assertSame('halb voll', $container->fresh()->status_note);

        // Freigeben löscht die Fahrer-Notiz
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben");
        $this->assertNull($container->fresh()->status_note);

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/beim-kunden", ['location' => 'Kirchfeld']);
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/zurueck", ['location' => 'Werk']);
        $this->assertSame(ContainerStatus::Free, $container->fresh()->status);
        $this->assertNull($container->fresh()->status_note);
    }

    public function test_container_notiz_nur_buero_fahrer_sieht_sie(): void
    {
        $container = $this->container();

        // Fahrer: Standort mit GPS ja, Container-Notiz nein
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/daten", [
            'location' => 'Werk Rauscheröd', 'latitude' => '48.6178', 'longitude' => '13.2271', 'notes' => 'Tür klemmt',
        ])->assertSessionHasNoErrors();
        $container->refresh();
        $this->assertNotNull($container->mapUrl());
        $this->assertNull($container->notes);
        $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}")->assertDontSee('name="notes"', false);

        // Büro pflegt die Notiz, Fahrer sieht sie (nur lesen)
        $this->actingAs($this->admin)->put("/container/{$container->id}", ['number' => '07', 'size_m3' => 20, 'is_active' => '1', 'notes' => 'Tür klemmt'])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->admin->id, $container->fresh()->notes_updated_by);
        $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}")
            ->assertSee('Notiz zum Container (vom Büro)')->assertSee('Tür klemmt');
    }

    // ---------- Abgleich Büro ----------

    public function test_buero_lagerort_container_setzt_belegt_und_entfernen_gibt_frei(): void
    {
        $charge = $this->charge(ChargeStatus::Ordered);
        $container = $this->container();

        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id]);
        $this->assertSame(ContainerStatus::Occupied, $container->fresh()->status);
        $this->assertSame($charge->id, $container->fresh()->currentOccupancy->charge_id);

        $location = $charge->locations()->where('type', LocationType::Container->value)->firstOrFail();
        $this->actingAs($this->admin)->delete("/chargen/{$charge->id}/lagerorte/{$location->id}");
        $this->assertSame(ContainerStatus::Free, $container->fresh()->status);
        $this->assertNull($container->fresh()->currentOccupancy);
    }

    // ---------- Keine Doppelbelegung (Mike, 24.11.2026) ----------

    public function test_buero_kann_belegten_container_nicht_zweiter_charge_geben(): void
    {
        $first = $this->charge(ChargeStatus::Running);
        $second = $this->charge(ChargeStatus::Ordered);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $first->id]);

        $this->actingAs($this->admin)->get("/chargen/{$second->id}")->assertSee('belegt mit '.$first->number);
        $this->actingAs($this->admin)->post("/chargen/{$second->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id])
            ->assertSessionHasErrors(['container_id' => "Container 07 (20 m³) ist schon mit {$first->number} belegt. Er muss erst entleert und freigegeben werden."]);
        $this->assertSame([], $second->fresh()->containerIds());
        $this->assertSame($first->id, $container->fresh()->currentOccupancy->charge_id);

        // Nach dem Freigeben geht es
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben");
        $this->actingAs($this->admin)->post("/chargen/{$second->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($second->id, $container->fresh()->currentOccupancy->charge_id);
    }

    public function test_buero_darf_container_charge_unbekannt_zuordnen(): void
    {
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => 'unbekannt']);
        $charge = $this->charge(ChargeStatus::Ordered);

        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($charge->id, $container->fresh()->currentOccupancy->charge_id);
        $this->assertSame(1, $container->occupancies()->count(), 'keine zweite Belegung');
    }

    public function test_gleichzeitiges_belegen_nur_der_erste_zaehlt(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $container = $this->container();

        // Fahrer 2 hat die Seite noch mit "frei" offen ...
        $stale = Container::find($container->id);
        // ... Fahrer 1 belegt zuerst
        $this->actingAs($this->driver);
        ContainerService::occupy($container, $charge);

        $this->expectException(ContainerOccupiedException::class);
        try {
            ContainerService::occupy($stale, null);
        } finally {
            $this->assertSame(1, $container->occupancies()->count());
            $this->assertSame($charge->id, $container->fresh()->currentOccupancy->charge_id);
        }
    }

    public function test_belegen_eines_belegten_containers_wird_abgelehnt(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);

        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => 'unbekannt'])
            ->assertRedirect("/fahrer/container/{$container->id}")->assertSessionHasErrors('charge');
        $this->assertSame(1, $container->occupancies()->count());

        // Doppelt "freigeben" gedrückt: zweites Mal freundlich, ohne doppelten Verlauf
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben");
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben")
            ->assertSessionHas('status', 'Container 07 ist schon frei.');
        $this->assertSame(1, $container->events()->where('type', 'released')->count());
    }

    public function test_charge_mit_belegtem_container_nicht_loeschbar_container_nicht_ausmusterbar(): void
    {
        $charge = $this->charge(ChargeStatus::Running);
        $container = $this->container();
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);

        $this->actingAs($this->admin)->delete("/chargen/{$charge->id}")->assertSessionHasErrors('loeschen');
        $this->assertFalse($charge->fresh()->trashed());

        $this->actingAs($this->admin)->put("/container/{$container->id}", ['number' => '07', 'is_active' => '0'])
            ->assertSessionHasErrors('is_active');
        $this->assertTrue($container->fresh()->is_active);

        // Nach dem Freigeben geht beides
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/freigeben");
        $this->actingAs($this->admin)->put("/container/{$container->id}", ['number' => '07', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->delete("/chargen/{$charge->id}")->assertSessionHasNoErrors();
        $this->assertTrue($charge->fresh()->trashed());
    }

    public function test_fehlerseiten_auf_deutsch(): void
    {
        $heap = CollectionHeap::createWithNumber(['kind' => 'small_deliveries']);
        $heap->forceFill(['status' => 'released'])->save();
        // Folge-Charge bei einem freigegebenen Haufwerk ist nicht möglich -> deutsche Seite statt "Bad Request"
        $this->actingAs($this->admin)->post("/sammelhaufwerke/{$heap->id}/folge-charge")
            ->assertStatus(400)->assertSee('Das geht gerade nicht');
    }

    // ---------- Rechte ----------

    public function test_rechte(): void
    {
        $charge = $this->charge();
        $container = $this->container();
        $reader = User::factory()->readOnly()->create();

        // Nur lesen: keine Fahrer-Aktionen
        $this->actingAs($reader)->get('/fahrer')->assertForbidden();
        $this->actingAs($reader)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id])->assertForbidden();
        $this->actingAs($reader)->get('/container')->assertOk();
        // Eigener Menüpunkt "Container" im Hauptmenü (Mike, 24.11.2026)
        $this->actingAs($reader)->get('/')->assertSee('<a href="'.route('container.index').'"', false);

        // Fahrer: kein Büro, keine Charge-Seite, keine Zuordnung, keine Glocke
        $this->actingAs($this->driver)->get("/chargen/{$charge->id}")->assertForbidden();
        $this->actingAs($this->driver)->get('/container')->assertForbidden();
        $this->actingAs($this->driver)->post("/container/{$container->id}/zuordnen", ['charge_id' => $charge->id])->assertForbidden();
        $this->actingAs($this->driver)->get('/benachrichtigungen')->assertForbidden();

        // Fahrer sieht von der Charge nur die freigegebenen Angaben, keinen Link zur Charge
        $charge->update(['driver_notes' => 'Zufahrt hinten']);
        $charge->documents()->create(['category' => DocumentCategory::Ve, 'original_name' => 'VE_geheim.pdf']);
        $this->actingAs($this->driver)->post("/fahrer/container/{$container->id}/belegen", ['charge' => $charge->id]);
        $this->actingAs($this->driver)->get("/fahrer/container/{$container->id}")
            ->assertSee($charge->number)->assertSee('Gemischte Bauabfälle')->assertSee('Baugebiet Kirchfeld #15957')
            ->assertDontSee('VE_geheim.pdf')->assertDontSee(route('chargen.show', $charge));
    }

    // ---------- Benachrichtigungen ----------

    public function test_glocke_und_wiedervorlage(): void
    {
        $charge = $this->charge(ChargeStatus::Offered, ['follow_up_date' => today()]);
        Cache::flush();

        $this->assertSame(1, NotificationCenter::notifyDueFollowUps()); // erster Aufruf meldet
        Cache::flush();
        $this->assertSame(0, NotificationCenter::notifyDueFollowUps(), 'nur einmal je Datum');

        $page = $this->actingAs($this->admin)->get('/')->assertOk();
        $page->assertSee('glocke-zahl', false);

        $notification = $this->admin->unreadNotifications()->firstOrFail();
        $this->assertStringContainsString("Wiedervorlage fällig: {$charge->number}", $notification->data['title']);

        $this->actingAs($this->admin)->get("/benachrichtigungen/{$notification->id}")->assertRedirect(route('chargen.show', $charge));
        $this->assertSame(0, $this->admin->unreadNotifications()->count());

        // Neue Wiedervorlage -> neue Benachrichtigung
        $charge->update(['follow_up_date' => today()->addDay()]);
        $this->travel(1)->days();
        Cache::flush();
        $this->assertSame(1, NotificationCenter::notifyDueFollowUps());
    }
}
