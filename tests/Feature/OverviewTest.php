<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Models\Charge;
use App\Models\Classification;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\User;
use App\Services\ChargeOverview;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Kennzahlen und Filter der Startseite (Kap. 6.1).
 */
class OverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ConstructionSite $site;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-23 10:00'); // Montag, KW 48
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create();
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber']);
        $this->site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function charge(ChargeStatus $status, array $attributes = []): Charge
    {
        $this->actingAs($this->admin);
        $charge = Charge::createWithNumber($attributes + ['construction_site_id' => $this->site->id, 'material' => 'Boden', 'execution_type' => 'regie']);
        $charge->forceFill(['status' => $status])->save();

        return $charge;
    }

    public function test_kennzahlen(): void
    {
        $rauscheroed = DisposalSite::where('name', 'Grube Rauscheröd')->value('id');

        // offen, ohne Besonderheiten
        $this->charge(ChargeStatus::Request);
        // angekündigt in KW 49 -> zählt (bis Ende KW 50)
        $announced = $this->charge(ChargeStatus::Announced, ['scheduled_date' => '2026-12-02']);
        // angekündigt erst in KW 52 -> zählt nicht
        $this->charge(ChargeStatus::Announced, ['scheduled_date' => '2026-12-21']);
        // Wiedervorlage fällig
        $followUp = $this->charge(ChargeStatus::Offered, ['follow_up_date' => '2026-11-23']);
        // Wiedervorlage erst morgen -> nicht fällig
        $this->charge(ChargeStatus::Offered, ['follow_up_date' => '2026-11-24']);
        // Beauftragt, VE fehlt -> Handlungsbedarf
        $missingVe = $this->charge(ChargeStatus::Ordered, ['disposal_site_id' => $rauscheroed]);
        // Beauftragt, VE da, aber Z1.1 für Rauscheröd -> Handlungsbedarf (Warnung)
        $tooHigh = $this->charge(ChargeStatus::Ordered, [
            'disposal_site_id' => $rauscheroed,
            'classification_id' => Classification::where('name', 'Z1.1')->value('id'),
        ]);
        $tooHigh->documents()->create(['category' => DocumentCategory::Ve, 'original_name' => 've.pdf']);
        // Beauftragt, ohne Ausführung -> Handlungsbedarf
        $noExecution = $this->charge(ChargeStatus::Ordered, ['execution_type' => null]);
        // Anfrage mit fehlender VE -> noch kein Handlungsbedarf
        $this->charge(ChargeStatus::Request, ['disposal_site_id' => $rauscheroed]);
        // Archiv zählt nirgends
        $this->charge(ChargeStatus::Completed, ['follow_up_date' => '2026-11-01']);
        $this->charge(ChargeStatus::NotOrdered);

        $overview = ChargeOverview::compute();

        $this->assertSame(9, $overview->open);
        $this->assertSame([$announced->id], $overview->announcedIds);
        $this->assertSame(50, $overview->announcedUntil->isoWeek());
        $this->assertSame([$followUp->id], $overview->followUpIds);
        $this->assertEqualsCanonicalizing([$missingVe->id, $tooHigh->id, $noExecution->id], $overview->actionIds);
    }

    public function test_kachel_filtert_die_liste(): void
    {
        $rauscheroed = DisposalSite::where('name', 'Grube Rauscheröd')->value('id');
        $action = $this->charge(ChargeStatus::Ordered, ['disposal_site_id' => $rauscheroed]);
        $fine = $this->charge(ChargeStatus::Request);

        $this->actingAs($this->admin)->get('/?filter=handlung')
            ->assertOk()
            ->assertSee('Handlungsbedarf')
            ->assertSee($action->number)
            ->assertDontSee($fine->number);

        $this->actingAs($this->admin)->get('/')
            ->assertSee('Offene Chargen')
            ->assertSee($action->number)
            ->assertSee($fine->number);
    }

    public function test_hinweisleiste_bei_faelliger_wiedervorlage(): void
    {
        $this->charge(ChargeStatus::Offered, ['follow_up_date' => '2026-11-20']);

        // Seit 10.12.2026 keine eigene Hinweisleiste mehr: die Kachel „Nachfassen“ ist gelb hervorgehoben
        $this->actingAs($this->admin)->get('/')->assertDontSee('Wiedervorlage fällig:')
            ->assertSee('kennzahl kennzahl-gelb', false)->assertSee('Nachfassen (Wiedervorlage)');
    }

    public function test_kunde_und_baustelle_sind_verlinkt(): void
    {
        $this->charge(ChargeStatus::Offered);

        $this->actingAs($this->admin)->get('/')->assertOk()
            ->assertSee('href="'.route('kunden.show', $this->site->customer_id).'"', false)
            ->assertSee('href="'.route('baustellen.show', $this->site).'"', false)
            ->assertSee('#100850')->assertSee('#15957');
    }

    public function test_unbekannter_filter_zeigt_offene(): void
    {
        $this->actingAs($this->admin)->get('/?filter=quatsch')->assertOk()->assertSee('Offene Chargen');
    }
}
