<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\User;
use App\Models\WasteCode;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AVV Kapitel 17 vollständig und die 5 meistverwendeten oben (Mike, 25.11.2026).
 */
class WasteCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_kapitel_17_vollstaendig_mit_gefaehrlichen(): void
    {
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(38, WasteCode::where('code', 'like', '17 %')->count());
        $this->assertSame(16, WasteCode::where('is_hazardous', true)->count());
        $this->assertSame('17 06 05*', WasteCode::where('code', '17 06 05')->first()->displayCode());
        $this->assertSame('Beton', WasteCode::where('code', '17 01 01')->value('description'));
        $this->assertStringContainsString('17 09 02 und 17 09 03', WasteCode::where('code', '17 09 04')->value('description'));
    }

    public function test_einspielen_ist_wiederholbar(): void
    {
        $this->seed(MasterDataSeeder::class);
        (new MasterDataSeeder)->seedWasteCodes();

        $this->assertSame(38, WasteCode::count());
    }

    public function test_die_fuenf_meistverwendeten_stehen_oben(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);

        // 6 Schlüssel mit unterschiedlich vielen Chargen: 6x, 5x, 4x, 3x, 2x, 1x
        $codes = ['17 05 04', '17 01 07', '17 05 06', '17 09 04', '17 03 02', '17 02 01'];
        foreach ($codes as $i => $code) {
            for ($n = 0; $n < 6 - $i; $n++) {
                Charge::createWithNumber([
                    'construction_site_id' => $site->id, 'material' => 'Test', 'quantity' => 1, 'quantity_unit' => 't',
                    'waste_code_id' => WasteCode::where('code', $code)->value('id'),
                ]);
            }
        }

        $grouped = WasteCode::forSelectGrouped();
        $this->assertSame(array_slice($codes, 0, 5), $grouped['top']->pluck('code')->all());
        $this->assertSame(33, $grouped['rest']->count());
        $this->assertSame('17 01 01', $grouped['rest']->first()->code, 'Rest nach Schlüssel sortiert');
        $this->assertContains('17 02 01', $grouped['rest']->pluck('code')->all(), 'Platz 6 steht im Rest');

        $this->get(route('chargen.create'))->assertOk()
            ->assertSee('Häufig verwendet')
            ->assertSee('data-oft="6"', false);
    }

    public function test_ohne_verwendung_keine_hervorhebung(): void
    {
        $this->seed(MasterDataSeeder::class);

        $grouped = WasteCode::forSelectGrouped();
        $this->assertTrue($grouped['top']->isEmpty());
        $this->assertSame(38, $grouped['rest']->count());
    }
}
