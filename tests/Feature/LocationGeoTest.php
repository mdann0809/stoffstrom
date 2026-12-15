<?php

namespace Tests\Feature;

use App\Enums\LocationType;
use App\Models\Charge;
use App\Models\CollectionHeap;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\User;
use App\Support\GeoPoint;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Standort (Google Maps / GPS) für Lagerorte ohne Container und Sammelhaufwerke,
 * auch auf dem Steckbrief (Mike, 10.12.2026).
 */
class LocationGeoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Charge $charge;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Baugebiet Kirchfeld']);
        $this->charge = Charge::createWithNumber(['customer_id' => $customer->id, 'construction_site_id' => $site->id, 'material' => 'Bodenaushub']);
    }

    public function test_links_und_koordinaten_werden_erkannt(): void
    {
        $cases = [
            'https://www.google.com/maps/place/Kirchfeld/@48.6100000,13.2200000,17z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d48.6123456!4d13.2234567' => [48.6123456, 13.2234567],
            'https://maps.google.com/?q=48.6123,13.2234' => [48.6123, 13.2234],
            'https://www.google.com/maps/search/?api=1&query=48.6123%2C13.2234' => [48.6123, 13.2234],
            'https://www.google.com/maps/@48.61,13.22,15z' => [48.61, 13.22],
            '48.612345, 13.223456' => [48.612345, 13.223456],
            'GPS 48,612345 / 13,223456' => [48.612345, 13.223456],
        ];
        foreach ($cases as $input => $expected) {
            $this->assertSame($expected, GeoPoint::parse($input), $input);
        }
        $this->assertNull(GeoPoint::parse('Kirchfeld Ostseite'));
        $this->assertNull(GeoPoint::parse('99.1, 13.2'));
        $this->assertSame('48,61235 / 13,22346', GeoPoint::label('48.6123456', '13.2234567'));
    }

    public function test_kurzlink_wird_ueber_google_aufgeloest(): void
    {
        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => 'https://www.google.com/maps/place/X/@48.6,13.2,17z/data=!3d48.6111!4d13.2222'])]);

        $this->assertSame([48.6111, 13.2222], GeoPoint::parse('https://maps.app.goo.gl/AbCdEf123'));
    }

    public function test_lagerort_mit_beschreibung_und_standort_anlegen_und_aendern(): void
    {
        $this->post("/chargen/{$this->charge->id}/lagerorte", [
            'type' => 'site', 'description' => 'Ostseite, neben der Einfahrt', 'geo' => 'https://maps.google.com/?q=48.6123,13.2234',
        ])->assertSessionHasNoErrors();

        $location = $this->charge->locations()->firstOrFail();
        $this->assertSame('48.6123000', $location->latitude);
        $this->assertSame('13.2234000', $location->longitude);
        $this->get("/chargen/{$this->charge->id}")->assertSee('48,6123 / 13,2234')->assertSee('Ortsbeschreibung / Adresse');

        // Nicht erkannt -> Fehler, nichts gespeichert
        $this->put("/chargen/{$this->charge->id}/lagerorte/{$location->id}", ['description' => 'x', 'geo' => 'irgendwo'])
            ->assertSessionHasErrors('geo');
        $this->assertSame('Ostseite, neben der Einfahrt', $location->fresh()->description);

        // Ändern, dann Standort löschen (Feld leer)
        $this->put("/chargen/{$this->charge->id}/lagerorte/{$location->id}", ['description' => 'Westseite', 'geo' => '48.7, 13.3'])
            ->assertSessionHasNoErrors();
        $this->assertSame('48.7000000', $location->fresh()->latitude);
        $this->assertTrue($this->charge->events()->where('body', 'like', 'Lagerort geändert:%Westseite%')->exists());
        $this->put("/chargen/{$this->charge->id}/lagerorte/{$location->id}", ['description' => 'Westseite', 'geo' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($location->fresh()->latitude);
    }

    public function test_container_lagerort_bekommt_keinen_eigenen_standort(): void
    {
        $container = \App\Models\Container::create(['number' => '9']);
        $this->post("/chargen/{$this->charge->id}/lagerorte", ['type' => 'container', 'container_id' => $container->id, 'geo' => '48.6, 13.2'])
            ->assertSessionHasNoErrors();
        $this->assertNull($this->charge->locations()->firstOrFail()->latitude);
    }

    public function test_sammelhaufwerk_standort_und_steckbrief(): void
    {
        $this->post('/sammelhaufwerke', ['kind' => 'small_deliveries', 'area' => 'Fläche Nord', 'geo' => '48.55, 13.11'])
            ->assertSessionHasNoErrors();
        $heap = CollectionHeap::latest('id')->firstOrFail();
        $this->assertSame('48.5500000', $heap->latitude);
        $this->get("/sammelhaufwerke/{$heap->id}")->assertSee('48,55 / 13,11');

        $this->charge->locations()->create(['type' => LocationType::Heap, 'collection_heap_id' => $heap->id]);
        $this->charge->locations()->create(['type' => LocationType::Area, 'description' => 'Halle 2', 'latitude' => 48.6, 'longitude' => 13.2]);

        $response = $this->get("/chargen/{$this->charge->id}/steckbrief")->assertOk()->assertSee('In Google Maps öffnen');
        $this->assertSame([
            ['text' => $heap->label(), 'detail' => 'Fläche Nord', 'gps' => '48,55 / 13,11', 'karte' => 'maps.google.com/?q=48.55,13.11'],
            ['text' => 'Fläche / Sonstiges', 'detail' => 'Halle 2', 'gps' => '48,6 / 13,2', 'karte' => 'maps.google.com/?q=48.6,13.2'],
        ], $response->viewData('data')['lagerorte']);
    }
}
