<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Models\Charge;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\User;
use App\Services\ChargeOverview;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Wunsch 11 (Mike, 25.11.2026): Chargen vor "Beauftragt", die 6 Tage oder länger
 * nicht bearbeitet wurden, erscheinen im Handlungsbedarf zum Nachhaken.
 */
class StaleChargeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ConstructionSite $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $this->site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Charge anlegen, die vor $days Tagen zuletzt bearbeitet wurde */
    private function chargeFrom(int $daysAgo, ChargeStatus $status = ChargeStatus::Offered): Charge
    {
        Carbon::setTestNow(Carbon::now()->subDays($daysAgo));
        $charge = Charge::createWithNumber([
            'construction_site_id' => $this->site->id, 'material' => 'Bodenaushub', 'quantity' => 100, 'quantity_unit' => 't',
            'execution_type' => 'leistung',
        ], $status);
        $charge->logEvent('system', 'Charge angelegt');
        Carbon::setTestNow();

        return $charge;
    }

    public function test_ab_sechs_tagen_ohne_bearbeitung_handlungsbedarf(): void
    {
        $five = $this->chargeFrom(5);
        $six = $this->chargeFrom(6);
        $ten = $this->chargeFrom(10, ChargeStatus::Arising);

        $this->assertNull($five->fresh()->staleDays());
        $this->assertSame(6, $six->fresh()->staleDays());
        $this->assertSame(10, $ten->fresh()->staleDays());

        $ids = ChargeOverview::compute()->actionIds;
        $this->assertNotContains($five->id, $ids);
        $this->assertContains($six->id, $ids);
        $this->assertContains($ten->id, $ids);
    }

    public function test_eine_notiz_setzt_die_uhr_zurueck(): void
    {
        $charge = $this->chargeFrom(8);
        $this->assertSame(8, $charge->fresh()->staleDays());

        $this->post("/chargen/{$charge->id}/verlauf", ['type' => 'note', 'body' => 'Kunde angerufen, entscheidet nächste Woche']);

        $this->assertNull($charge->fresh()->staleDays());
        $this->assertNotContains($charge->id, ChargeOverview::compute()->actionIds);
    }

    public function test_auch_aenderung_an_der_charge_zaehlt(): void
    {
        $charge = $this->chargeFrom(8);

        $charge->fresh()->update(['material' => 'Bodenaushub Z1.1']);

        $this->assertNull($charge->fresh()->staleDays());
    }

    public function test_wiedervorlage_meldung_zaehlt_nicht_als_bearbeitung(): void
    {
        $charge = $this->chargeFrom(10);
        $charge->forceFill(['follow_up_date' => today()->subDay()])->saveQuietly();
        \Illuminate\Support\Facades\DB::table('charges')->where('id', $charge->id)->update(['updated_at' => now()->subDays(10)]);
        $this->assertSame(10, $charge->fresh()->staleDays());

        \Illuminate\Support\Facades\Cache::flush();
        $this->assertSame(1, \App\Services\NotificationCenter::notifyDueFollowUps());

        $this->assertSame(10, $charge->fresh()->staleDays(), 'Glocken-Meldung darf das Nachhaken nicht zurücksetzen');
    }

    public function test_beauftragt_und_nicht_beauftragt_zaehlen_nicht(): void
    {
        $ordered = $this->chargeFrom(20, ChargeStatus::Ordered);
        $notOrdered = $this->chargeFrom(20, ChargeStatus::NotOrdered);

        $this->assertNull($ordered->fresh()->staleDays());
        $this->assertNull($notOrdered->fresh()->staleDays());
        $this->assertNotContains($notOrdered->id, ChargeOverview::compute()->actionIds);
    }

    public function test_liste_zeigt_den_grund(): void
    {
        $charge = $this->chargeFrom(7);

        $this->get(route('start', ['filter' => 'handlung']))->assertOk()
            ->assertSee($charge->number)
            ->assertSee('seit 7 Tagen nicht bearbeitet')
            ->assertSee('Handlungsbedarf (nachhaken, Unterlagen fehlen)');
    }
}
