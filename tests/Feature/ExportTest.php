<?php

namespace Tests\Feature;

use App\Enums\DocumentCategory;
use App\Models\Charge;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\User;
use App\Services\ArchiveExport;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use ZipArchive;

/**
 * Export & Backup (Kap. 8): Archiv-Export (Ebene 2) und Backups herunterladen.
 */
class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Charge $charge;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create(['name' => 'Mike']);

        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Baugebiet Kirchfeld']);
        $this->actingAs($this->admin);
        $this->charge = Charge::createWithNumber([
            'construction_site_id' => $site->id, 'material' => 'Bodenaushub Z1.1 / Süd', 'quantity' => 600, 'quantity_unit' => 't',
        ]);
        $this->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => DocumentCategory::Ve->value,
            'files' => [UploadedFile::fake()->createWithContent('VE Kirchfeld.pdf', '%PDF-1.4 test')],
        ]);
        $this->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'phone', 'phone_partner' => 'Hr. Maier', 'body' => 'Abfuhr nächste Woche']);
    }

    public function test_archiv_zip_mit_pdf_dokumenten_und_excel(): void
    {
        $path = ArchiveExport::create();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $folder = 'Chargen/'.$this->charge->number.' Bodenaushub Z1.1 - Süd'; // "/" im Namen wird ersetzt
        $this->assertContains($folder.'/'.$this->charge->number.' – Übersicht.pdf', $names);
        $this->assertContains($folder.'/Dokumente/VE Kirchfeld.pdf', $names);
        $this->assertContains('Gesamtliste.xlsx', $names);
        $this->assertContains('LIESMICH.txt', $names);

        $this->assertStringStartsWith('%PDF', $zip->getFromName($folder.'/'.$this->charge->number.' – Übersicht.pdf'));

        // Excel lesbar, mit Kopfzeile und Charge
        $xlsx = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
        file_put_contents($xlsx, $zip->getFromName('Gesamtliste.xlsx'));
        $sheet = IOFactory::load($xlsx)->getActiveSheet();
        $this->assertSame('Charge-Nr.', $sheet->getCell('A1')->getValue());
        $this->assertSame($this->charge->number, $sheet->getCell('A2')->getValue());
        $this->assertSame('Huber Tiefbau GmbH #100850', $sheet->getCell('C2')->getValue());
        $this->assertSame(1, $sheet->getCell('Q2')->getValue());
        $zip->close();
        @unlink($xlsx);
        @unlink($path);
    }

    public function test_pdf_enthaelt_verlauf_und_umlaute(): void
    {
        $html = view('export.charge-pdf', ['charge' => ArchiveExport::charges()->first(), 'firma' => 'Firma', 'datum' => 'heute'])->render();
        $this->assertStringContainsString('Hr. Maier', $html);
        $this->assertStringContainsString('Abfuhr nächste Woche', $html);
        $this->assertStringContainsString('Baugebiet Kirchfeld #15957', $html);
        $this->assertStringStartsWith('%PDF', ArchiveExport::chargePdf(ArchiveExport::charges()->first()));
    }

    public function test_download_ueber_die_seite_und_rechte(): void
    {
        $this->actingAs($this->admin)->get('/export')->assertOk()->assertSee('Archiv herunterladen');
        $response = $this->actingAs($this->admin)->post('/export/archiv');
        $response->assertOk()->assertHeader('content-type', 'application/zip');
        $this->assertStringContainsString('Stoffstrom-Archiv-alle-', $response->headers->get('content-disposition'));

        $reader = User::factory()->readOnly()->create();
        $this->actingAs($reader)->get('/export')->assertForbidden();
        $this->actingAs($reader)->post('/export/archiv')->assertForbidden();
        $this->actingAs(User::factory()->driver()->create())->post('/export/backup')->assertForbidden();
    }

    public function test_backup_erstellen_und_herunterladen(): void
    {
        config(['stoffstrom.backup.ordner' => storage_path('framework/testing/backups-'.uniqid())]);

        $this->actingAs($this->admin)->post('/export/backup')->assertRedirect('/export');
        $page = $this->actingAs($this->admin)->get('/export')->assertSee('stoffstrom-backup-');
        preg_match('/stoffstrom-backup-[0-9_\-]+\.zip/', $page->getContent(), $m);

        $this->actingAs($this->admin)->get('/export/backup/'.$m[0])->assertOk();
        // Keine anderen Dateien über diese Adresse
        $this->actingAs($this->admin)->get('/export/backup/..%2F.env')->assertNotFound();
        $this->actingAs($this->admin)->get('/export/backup/stoffstrom-backup-1999.zip')->assertNotFound();

        File::deleteDirectory(config('stoffstrom.backup.ordner'));
    }
}
