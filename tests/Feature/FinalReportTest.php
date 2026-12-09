<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Models\Charge;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Document;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Abschlussbericht (Mike, 30.11.2026) – Server-Teil; das Zusammenfügen macht der Browser */
class FinalReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Charge $charge;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);
        $this->admin = User::factory()->create();

        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);
        $this->actingAs($this->admin);
        $this->charge = Charge::createWithNumber([
            'construction_site_id' => $site->id,
            'material' => 'Bodenaushub',
            'quantity' => 600,
            'quantity_unit' => 't',
            'disposal_site_id' => DisposalSite::where('name', 'Grube Linden')->value('id'),
            'execution_type' => 'leistung',
        ]);
    }

    private function document(string $name, DocumentCategory $category, string $content, ?string $time = null): Document
    {
        $path = 'dokumente/'.$this->charge->id.'/'.uniqid().'.'.pathinfo($name, PATHINFO_EXTENSION);
        Storage::disk('local')->put($path, $content);
        $doc = $this->charge->documents()->create([
            'category' => $category, 'original_name' => $name, 'path' => $path,
            'mime_type' => 'application/octet-stream', 'size' => strlen($content), 'uploaded_by' => $this->admin->id,
        ]);
        if ($time) {
            $doc->forceFill(['created_at' => $time])->save();
        }

        return $doc;
    }

    private function png(): string
    {
        $img = imagecreatetruecolor(40, 20);
        ob_start();
        imagepng($img);

        return ob_get_clean();
    }

    public function test_grundlage_enthaelt_bericht_und_dokumente_nach_kategorie(): void
    {
        $ve = $this->document('VE.pdf', DocumentCategory::Ve, '%PDF-1.4 test');
        $analyse = $this->document('Analyse.pdf', DocumentCategory::Analysis, '%PDF-1.4 test');
        $foto = $this->document('Foto.png', DocumentCategory::Photo, $this->png());
        $mail = $this->document('Anfrage.msg', DocumentCategory::Other, 'msg');
        $excel = $this->document('Mengen.xlsx', DocumentCategory::Other, 'xlsx');
        $this->document('Kosten Labor.pdf', DocumentCategory::AnalysisCost, '%PDF-1.4 kosten');
        $this->document('Abschlussbericht alt.pdf', DocumentCategory::FinalReport, '%PDF-1.4 alt');
        $this->charge->logEvent('email', 'Anfrage Entsorgung', 'Sehr geehrte Damen und Herren …', ['from' => 'a@example.org', 'document_id' => $mail->id]);
        $this->charge->logEvent('phone', 'Termin', 'Abholung Dienstag', ['partner' => 'Herr Huber']);

        $json = $this->get("/chargen/{$this->charge->id}/abschlussbericht/grundlage")->assertOk()->json();

        $this->assertStringStartsWith('%PDF', base64_decode($json['pdf']));
        $this->assertSame(1, $json['sections']['daten']);
        $this->assertNotNull($json['sections']['schriftverkehr']);

        // Reihenfolge nach Kategorie, Abschlussbericht selbst nicht dabei
        $this->assertSame([$analyse->id, $ve->id, $foto->id, $mail->id, $excel->id], array_column($json['documents'], 'id'));
        $this->assertSame(['pdf', 'pdf', 'image', 'mail', 'file'], array_column($json['documents'], 'kind'));

        // Jede Kopfseite hat eine eigene Seite, aufsteigend nach dem Schriftverkehr
        $pages = array_column($json['documents'], 'page');
        $this->assertSame($pages, array_values(array_unique($pages)));
        $this->assertGreaterThan($json['sections']['schriftverkehr'], $pages[0]);
        $sorted = $pages;
        sort($sorted);
        $this->assertSame($sorted, $pages);
    }

    public function test_kosten_der_analytik_auch_als_email_nicht_im_bericht(): void
    {
        $mail = $this->document('Rechnung Labor.msg', DocumentCategory::AnalysisCost, 'msg');
        $this->charge->logEvent('email', 'Rechnung Labor', 'Betrag 999 EUR', ['document_id' => $mail->id]);
        $this->charge->logEvent('note', null, 'normale Notiz');

        $titles = fn () => \App\Services\FinalReport::messages($this->charge->fresh())->pluck('body')->all();
        $this->assertSame(['normale Notiz'], $titles());
        $mail->delete();
        $this->assertSame(['normale Notiz'], $titles());
        $this->assertSame([], $this->get("/chargen/{$this->charge->id}/abschlussbericht/grundlage")->assertOk()->json('documents'));
    }

    public function test_fehlende_datei_wird_vermerkt(): void
    {
        $doc = $this->document('Weg.pdf', DocumentCategory::Ve, '%PDF');
        Storage::disk('local')->delete($doc->path);

        $json = $this->get("/chargen/{$this->charge->id}/abschlussbericht/grundlage")->assertOk()->json();
        $this->assertSame('missing', $json['documents'][0]['kind']);
        $this->assertNull($json['documents'][0]['url']);
    }

    public function test_bericht_wird_gespeichert_und_ersetzt_den_alten(): void
    {
        $upload = fn () => $this->post("/chargen/{$this->charge->id}/abschlussbericht", [
            'file' => UploadedFile::fake()->createWithContent('abschlussbericht.pdf', "%PDF-1.7\n%%EOF"),
        ], ['Accept' => 'application/json']);

        $upload()->assertOk()->assertJsonStructure(['url', 'name']);
        $first = Document::where('category', DocumentCategory::FinalReport)->firstOrFail();
        $this->assertStringStartsWith('Abschlussbericht '.$this->charge->number, $first->original_name);
        $this->assertTrue($this->charge->events()->where('body', 'like', '%Abschlussbericht%')->exists());

        $upload()->assertOk();
        $this->assertSoftDeleted($first);
        $this->assertSame(1, Document::where('category', DocumentCategory::FinalReport)->count());
    }

    public function test_nur_pdf_wird_angenommen(): void
    {
        $this->post("/chargen/{$this->charge->id}/abschlussbericht", [
            'file' => UploadedFile::fake()->createWithContent('bericht.pdf', 'kein pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_abschlussbericht_kann_man_nicht_hochladen(): void
    {
        $this->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => 'final_report',
            'files' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('category');
    }

    public function test_nur_lesen_darf_keinen_bericht_erstellen(): void
    {
        $reader = User::factory()->readOnly()->create();
        $this->actingAs($reader)->get("/chargen/{$this->charge->id}/abschlussbericht/grundlage")->assertForbidden();
        $this->actingAs($reader)->post("/chargen/{$this->charge->id}/abschlussbericht", [
            'file' => UploadedFile::fake()->createWithContent('b.pdf', "%PDF-1.7\n"),
        ])->assertForbidden();
    }

    public function test_abschliessen_startet_den_bericht_automatisch(): void
    {
        $this->document('VE.pdf', DocumentCategory::Ve, '%PDF-1.4');
        $this->document('Analyse.pdf', DocumentCategory::Analysis, '%PDF-1.4');
        $this->charge->forceFill(['status' => ChargeStatus::Invoiced])->save();

        $this->from("/chargen/{$this->charge->id}")
            ->post("/chargen/{$this->charge->id}/status", ['status' => 'completed'])
            ->assertSessionHas('abschlussbericht', true);

        $this->get("/chargen/{$this->charge->id}")->assertOk()
            ->assertSee('data-abschlussbericht', false);
        $this->withSession(['abschlussbericht' => true])->get("/chargen/{$this->charge->id}")
            ->assertSee('data-auto="1"', false);
    }

    /** Wunsch 24 (Mike, 09.12.2026): auch "Nicht beauftragt" kommt ins Archiv und bekommt den Bericht */
    public function test_nicht_beauftragt_startet_den_bericht_automatisch(): void
    {
        $this->charge->forceFill(['status' => ChargeStatus::Offered])->save();

        $this->from("/chargen/{$this->charge->id}")
            ->post("/chargen/{$this->charge->id}/status", ['status' => 'not_ordered', 'not_ordered_reason' => 'Mitbewerber'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('abschlussbericht', true);
    }

    public function test_status_innerhalb_offener_schritte_startet_keinen_bericht(): void
    {
        $this->charge->forceFill(['status' => ChargeStatus::Offered])->save();

        $this->from("/chargen/{$this->charge->id}")
            ->post("/chargen/{$this->charge->id}/status", ['status' => 'ordered'])
            ->assertSessionHas('abschlussbericht', false);
    }

    public function test_hinweis_erdprofi_nach_dem_speichern(): void
    {
        $this->post("/chargen/{$this->charge->id}/abschlussbericht", [
            'file' => UploadedFile::fake()->createWithContent('abschlussbericht.pdf', "%PDF-1.7\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertStringContainsString('im Erdprofi bei den Dokumenten ablegen', session('status'));
    }
}
