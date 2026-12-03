<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Classification;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\User;
use App\Models\WasteCode;
use App\Services\ChargeRules;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Einstufungen für Straßenaufbruch (Mike, 03.12.2026) */
class AsphaltTest extends TestCase
{
    use RefreshDatabase;

    private DisposalSite $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
        $this->actingAs(User::factory()->create());
        $this->site = DisposalSite::where('name', 'Grube Linden')->firstOrFail();
    }

    private function step(int $rank): Classification
    {
        return Classification::where('scale', 'asphalt')->where('rank', $rank)->firstOrFail();
    }

    private function charge(int $rank, string $avv = '17 03 02'): Charge
    {
        return Charge::createWithNumber([
            'customer_id' => Customer::firstOrCreate(['name' => 'Testkunde'], ['number' => '100850'])->id,
            'material' => 'Straßenaufbruch', 'disposal_site_id' => $this->site->id,
            'classification_id' => $this->step($rank)->id,
            'waste_code_id' => WasteCode::where('code', $avv)->value('id'),
        ])->fresh();
    }

    public function test_vier_stufen_und_kein_vergleich_mit_boden(): void
    {
        $this->assertSame(4, Classification::where('scale', 'asphalt')->count());
        $this->assertSame('Z0', Classification::ordered()->first()->name);
        $z0 = Classification::where('name', 'Z0')->first();
        $this->assertFalse($this->step(40)->isAbove($z0));
        $this->assertTrue($this->step(20)->isAbove($this->step(10)));
        Classification::ensureAsphalt();
        $this->assertSame(4, Classification::where('scale', 'asphalt')->count());
    }

    public function test_warnung_nur_mit_eigener_grenze(): void
    {
        $charge = $this->charge(30);
        $this->assertFalse(ChargeRules::classificationTooHigh($charge));
        $this->site->update(['max_asphalt_classification_id' => $this->step(20)->id]);
        $this->assertTrue(ChargeRules::classificationTooHigh($charge->fresh()));
        $this->get("/chargen/{$charge->id}")->assertOk()->assertSee('Einstufung passt nicht zum Ziel')->assertSee($this->step(20)->name);
        $this->get('/')->assertOk();
    }

    public function test_avv_hinweis(): void
    {
        $this->assertNull(ChargeRules::asphaltAvvHint($this->charge(30)));
        $this->assertNull(ChargeRules::asphaltAvvHint($this->charge(40, '17 03 01')));
        $wrong = $this->charge(40);
        $this->assertStringContainsString('17 03 01*', ChargeRules::asphaltAvvHint($wrong));
        $this->get("/chargen/{$wrong->id}")->assertSee('AVV-Schlüssel und Einstufung prüfen');
        $this->assertNotNull(ChargeRules::asphaltAvvHint($this->charge(10, '17 03 01')));
    }

    public function test_formulare_und_grenze_speichern(): void
    {
        $this->get('/chargen/create')->assertOk()->assertSee('Straßenaufbruch (Asphalt)')->assertSee($this->step(40)->name);
        $this->get('/einstufungen')->assertOk()->assertSee('Boden / Deponie');
        $this->get('/einstufungen/create')->assertOk();
        $this->get('/entsorgungsstellen')->assertOk();
        $this->get("/entsorgungsstellen/{$this->site->id}/edit")->assertOk()->assertSee('Straßenaufbruch: Annahme bis');

        $data = ['name' => 'Grube Linden', 'unit_tonnes' => '1', 'max_classification_id' => $this->site->max_classification_id];
        $this->put("/entsorgungsstellen/{$this->site->id}", $data + ['max_asphalt_classification_id' => $this->step(10)->id])->assertSessionHasNoErrors();
        $this->assertSame($this->step(10)->id, $this->site->fresh()->max_asphalt_classification_id);
        $this->put("/entsorgungsstellen/{$this->site->id}", $data + ['max_asphalt_classification_id' => $this->site->max_classification_id])->assertSessionHasErrors('max_asphalt_classification_id');
    }

    public function test_alte_backups_bekommen_die_stufen(): void
    {
        DB::table('classifications')->where('scale', 'asphalt')->delete();
        Classification::ensureAsphalt();
        $this->assertSame(4, Classification::where('scale', 'asphalt')->count());
    }
}
