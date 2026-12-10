<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Document;
use App\Models\User;
use App\Models\WasteCode;
use App\Services\Backup;
use App\Services\DemoData;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Steckbrief, Papierkorb, Änderungsprotokoll, Backup und Demodaten (Schritt 6).
 */
class Step6Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ConstructionSite $site;

    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->backupDir = storage_path('framework/testing/backups');
        File::deleteDirectory($this->backupDir);
        config(['stoffstrom.backup.ordner' => $this->backupDir]);

        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Mike']);
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $this->site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Baugebiet Kirchfeld', 'city' => 'Vilshofen']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDir);
        parent::tearDown();
    }

    private function charge(array $attributes = []): Charge
    {
        $this->actingAs($this->admin);

        return Charge::createWithNumber($attributes + ['construction_site_id' => $this->site->id, 'material' => 'Bodenaushub']);
    }

    // ---------- Änderungsprotokoll ----------

    public function test_aenderungen_werden_lesbar_protokolliert(): void
    {
        $charge = $this->charge(['quantity' => 600, 'quantity_unit' => 't']);

        $this->actingAs($this->admin)->put("/chargen/{$charge->id}", [
            'construction_site_id' => $this->site->id,
            'material' => 'Bodenaushub Z1.1',
            'quantity' => '650',
            'quantity_unit' => 't',
            'disposal_site_id' => DisposalSite::where('name', 'Grube Linden')->value('id'),
            'follow_up_date' => '2026-12-01',
        ]);

        $log = AuditLog::where('event', 'updated')->firstOrFail();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame(['Material', 'Bodenaushub', 'Bodenaushub Z1.1'], $log->changes['material']);
        $this->assertSame(['Menge', '600', '650'], $log->changes['quantity']);
        $this->assertSame(['Ziel', '–', 'Grube Linden'], $log->changes['disposal_site_id']);
        $this->assertSame(['Wiedervorlage', '–', '01.12.2026'], $log->changes['follow_up_date']);

        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/status", ['status' => 'offered']);
        $status = AuditLog::where('event', 'updated')->latest('id')->firstOrFail();
        $this->assertSame(['Status', 'Anfall', 'Angebot an Kunde'], $status->changes['status']);

        $this->actingAs(User::factory()->readOnly()->create())->get("/protokoll/charge/{$charge->id}")
            ->assertOk()->assertSee('Bodenaushub Z1.1')->assertSee('Grube Linden')->assertSee('Mike');
    }

    public function test_protokoll_nicht_fuer_fahrer(): void
    {
        $charge = $this->charge();
        $this->actingAs(User::factory()->driver()->create())->get("/protokoll/charge/{$charge->id}")->assertForbidden();
        $this->actingAs($this->admin)->get('/protokoll/quatsch/1')->assertNotFound();
    }

    // ---------- Papierkorb ----------

    public function test_geloeschte_charge_liegt_im_papierkorb_und_laesst_sich_wiederherstellen(): void
    {
        $charge = $this->charge();

        $this->actingAs($this->admin)->delete("/chargen/{$charge->id}")->assertRedirect('/');
        $this->assertSoftDeleted($charge);
        $this->get('/')->assertSee('liegt jetzt im Papierkorb');
        $this->get('/')->assertDontSee($charge->number);
        $this->get('/papierkorb')->assertOk()->assertSee($charge->number);

        $this->post("/papierkorb/charge/{$charge->id}/wiederherstellen")->assertRedirect();
        $this->assertNotSoftDeleted($charge);
        $this->get('/')->assertSee($charge->number);

        $events = AuditLog::where('auditable_id', $charge->id)->pluck('event')->all();
        $this->assertContains('deleted', $events);
        $this->assertContains('restored', $events);
    }

    public function test_endgueltig_loeschen_entfernt_auch_dateien(): void
    {
        $charge = $this->charge();
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/dokumente", [
            'category' => 've', 'files' => [UploadedFile::fake()->create('VE.pdf', 10, 'application/pdf')],
        ]);
        $path = Document::firstOrFail()->path;
        Storage::disk('local')->assertExists($path);

        // Endgültig löschen geht nur aus dem Papierkorb
        $this->delete("/papierkorb/charge/{$charge->id}")->assertNotFound();

        $this->delete("/chargen/{$charge->id}");
        $this->delete("/papierkorb/charge/{$charge->id}")->assertRedirect();

        $this->assertNull(Charge::withTrashed()->find($charge->id));
        $this->assertSame(0, Document::withTrashed()->count());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_baustelle_mit_chargen_und_kunde_mit_baustellen_nicht_loeschbar(): void
    {
        $this->charge();

        $this->actingAs($this->admin)->delete("/baustellen/{$this->site->id}")->assertSessionHasErrors('loeschen');
        $this->delete("/kunden/{$this->site->customer_id}")->assertSessionHasErrors('loeschen');
        $this->assertNotSoftDeleted($this->site);

        $intern = Customer::where('is_internal', true)->first();
        $this->delete("/kunden/{$intern->id}")->assertSessionHasErrors('loeschen');
    }

    public function test_charge_erst_nach_baustelle_wiederherstellen(): void
    {
        $charge = $this->charge();
        $this->actingAs($this->admin)->delete("/chargen/{$charge->id}");
        $this->delete("/baustellen/{$this->site->id}");
        $this->assertSoftDeleted($this->site);

        $this->post("/papierkorb/charge/{$charge->id}/wiederherstellen")->assertSessionHasErrors('papierkorb');
        $this->post("/papierkorb/baustelle/{$this->site->id}/wiederherstellen");
        $this->post("/papierkorb/charge/{$charge->id}/wiederherstellen")->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($charge);
    }

    public function test_nur_vollzugriff_darf_loeschen(): void
    {
        $charge = $this->charge();
        $reader = User::factory()->readOnly()->create();

        $this->actingAs($reader)->delete("/chargen/{$charge->id}")->assertForbidden();
        $this->actingAs($reader)->get('/papierkorb')->assertForbidden();
        $this->assertNotSoftDeleted($charge);
    }

    // ---------- Steckbrief ----------

    public function test_steckbrief_zeigt_fahrer_infos_aber_keine_internen_notizen(): void
    {
        $contact = $this->site->customer->contacts()->create(['name' => 'Hr. Maier', 'function' => 'Bauleiter', 'phone' => '0170 1234567']);
        $charge = $this->charge([
            'contact_id' => $contact->id,
            'waste_code_id' => WasteCode::where('code', '17 05 04')->value('id'),
            'quantity' => 600, 'quantity_unit' => 't', 'quantity_approx' => true,
            'disposal_site_id' => DisposalSite::where('name', 'Grube Linden')->value('id'),
            'driver_notes' => 'Zufahrt über den Kirchfeldweg.',
        ]);
        $charge->logEvent('note', null, 'INTERNE NOTIZ Preis 12 Euro/t');

        $response = $this->actingAs(User::factory()->readOnly()->create())->get("/chargen/{$charge->id}/steckbrief")
            ->assertOk()
            ->assertSee('Steckbrief für den Fahrer')
            ->assertSee('js/steckbrief.js')
            ->assertDontSee('INTERNE NOTIZ')
            ->assertDontSee('Euro')
            ->assertDontSee('Wiegeschein');

        // Genau diese Daten bekommt das Bild
        $data = $response->viewData('data');
        $this->assertSame($charge->number, $data['nummer']);
        $this->assertSame('Baugebiet Kirchfeld #15957', $data['baustelle']);
        $this->assertSame('Huber Tiefbau GmbH #100850', $data['kunde']);
        $this->assertSame($charge->status->needsRelease(), $data['freigegeben']);
        foreach (['ordered' => false, 'released' => true, 'running' => true, 'not_ordered' => false] as $status => $expected) {
            $charge->forceFill(['status' => $status])->save();
            $this->assertSame($expected, $this->actingAs(User::factory()->readOnly()->create())
                ->get("/chargen/{$charge->id}/steckbrief")->viewData('data')['freigegeben'], $status);
        }
        $this->assertSame($this->site->customer->addressLine() ?: null, $data['kundeAdresse']);
        $this->assertSame('Hr. Maier (Bauleiter)', $data['vorOrt']);
        $this->assertSame('0170 1234567', $data['telefon']);
        $this->assertSame('Grube Linden · Verfüllung', $data['ziel']);
        // „Annahme bis“ und „Betreiber“ entfallen, dafür Telefon der Annahme (Mike, 10.12.2026)
        $this->assertArrayNotHasKey('annahmeBis', $data);
        $this->assertArrayNotHasKey('betreiber', $data);
        $this->assertNull($data['zielTelefon']);
        DisposalSite::where('name', 'Grube Linden')->first()->update(['phone' => '08542 123-45']);
        $this->assertSame('08542 123-45', $this->actingAs(User::factory()->readOnly()->create())
            ->get("/chargen/{$charge->id}/steckbrief")->viewData('data')['zielTelefon']);
        $this->assertSame('ca. 600 t', $data['menge']);
        $this->assertSame('17 05 04', $data['avv']);
        $this->assertFalse($data['gefaehrlich']);
        $this->assertSame('Zufahrt über den Kirchfeldweg.', $data['hinweise']);
        $this->assertStringNotContainsString('INTERNE', json_encode($data));

        $this->actingAs(User::factory()->driver()->create())->get("/chargen/{$charge->id}/steckbrief")->assertForbidden();
    }

    // ---------- Backup ----------

    public function test_backup_und_wiederherstellung(): void
    {
        $charge = $this->charge(['material' => 'Original']);
        $this->actingAs($this->admin)->post("/chargen/{$charge->id}/dokumente", [
            'category' => 've', 'files' => [UploadedFile::fake()->createWithContent('VE.pdf', 'PDF-INHALT')],
        ]);
        $document = Document::firstOrFail();

        $this->artisan('stoffstrom:backup')->assertSuccessful();
        $zips = Backup::all();
        $this->assertCount(1, $zips);

        // Daten ändern und Datei löschen ...
        $charge->update(['material' => 'Geändert']);
        $this->charge(['material' => 'Nach dem Backup']);
        Storage::disk('local')->delete($document->path);

        // ... und Backup zurückspielen
        $this->artisan('stoffstrom:backup-wiederherstellen', ['--force' => true])->assertSuccessful();

        $this->assertSame('Original', Charge::find($charge->id)->material);
        $this->assertSame(1, Charge::count());
        $this->assertSame('PDF-INHALT', Storage::disk('local')->get($document->path));
        $this->assertTrue(User::where('username', $this->admin->username)->exists());
        $this->assertCount(2, Backup::all(), 'Original + Sicherheits-Backup vor dem Zurückspielen');
    }

    public function test_alte_backups_werden_nach_30_tagen_geloescht(): void
    {
        File::ensureDirectoryExists($this->backupDir);
        $old = $this->backupDir.'/stoffstrom-backup-2026-01-01_000000.zip';
        $new = $this->backupDir.'/stoffstrom-backup-2026-11-20_000000.zip';
        file_put_contents($old, 'x');
        file_put_contents($new, 'x');
        touch($old, now()->subDays(31)->getTimestamp());
        touch($new, now()->subDays(3)->getTimestamp());

        $this->assertSame(1, Backup::prune());
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($new);
    }

    // ---------- Demodaten ----------

    public function test_demodaten_einspielen_und_entfernen(): void
    {
        $real = $this->charge(['material' => 'Echte Charge']);

        $this->artisan('stoffstrom:demodaten')->assertSuccessful();
        $this->assertSame(11, Charge::where('is_demo', true)->count());
        $this->assertTrue(Charge::where('number', 'DEMO-0141')->exists());
        // #100850 gibt es schon echt -> Demo-Kunde bekommt keine Nummer
        $this->assertNull(Customer::where('is_demo', true)->where('name', 'Huber Tiefbau GmbH')->value('number'));
        // Echte Nummernfolge wird nicht gestört
        $this->assertSame('CH-'.now()->year.'-0002', Charge::nextNumber());
        $this->assertSame(0, AuditLog::where('auditable_type', Charge::class)->where('auditable_id', '!=', $real->id)->count());

        $demo = Charge::where('number', 'DEMO-0141')->first();
        $this->actingAs($this->admin)->get("/chargen/{$demo->id}")->assertOk()->assertSee('Verantwortliche Erklärung (VE) fehlt');
        $this->get('/')->assertOk()->assertSee('DEMO-0131');

        // Zweimal einspielen geht nicht
        $this->artisan('stoffstrom:demodaten')->expectsOutputToContain('schon eingespielt');

        $this->artisan('stoffstrom:demodaten', ['--entfernen' => true])->assertSuccessful();
        $this->assertSame(0, Charge::withTrashed()->where('is_demo', true)->count());
        $this->assertSame(0, Customer::withTrashed()->where('is_demo', true)->count());
        $this->assertSame(0, DisposalSite::withTrashed()->where('is_demo', true)->count());
        $this->assertSame(0, Document::withTrashed()->count());
        $this->assertTrue(Charge::whereKey($real->id)->exists(), 'Echte Daten bleiben');
        $this->assertSame(4, DisposalSite::count());
    }

    public function test_demodaten_auf_live_gesperrt(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('stoffstrom:demodaten')->assertFailed();
        $this->assertFalse(DemoData::exists());
    }
}
