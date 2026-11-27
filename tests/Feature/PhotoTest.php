<?php

namespace Tests\Feature;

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

/**
 * Fotos (Mike, 27.11.2026): Fotos an Notiz/Telefonnotiz, Bereich "Fotos" an der Charge,
 * fotografierte Dokumente werden zu einem PDF (ein Foto pro Seite, ohne die Fotos aufzubewahren).
 */
class PhotoTest extends TestCase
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
        $this->actingAs($this->admin);

        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);
        $this->charge = Charge::createWithNumber([
            'construction_site_id' => $site->id, 'material' => 'Bodenaushub', 'quantity' => 600, 'quantity_unit' => 't',
            'disposal_site_id' => DisposalSite::where('name', 'Grube Linden')->value('id'), 'execution_type' => 'leistung',
        ]);
    }

    // ---------- Fotos an Notizen ----------

    public function test_notiz_mit_fotos(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'note',
            'body' => 'Haufen an der Ostseite',
            'ev_photos' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.png', 400, 300)],
        ])->assertSessionHasNoErrors();

        $event = $this->charge->events()->where('type', 'note')->firstOrFail();
        $this->assertCount(2, $event->data['document_ids']);
        $this->assertSame(2, Document::where('category', DocumentCategory::Photo->value)->count());

        $page = $this->get("/chargen/{$this->charge->id}")->assertOk();
        $page->assertSee('Foto zur Notiz 1')->assertSee('Fotos (2)');
    }

    public function test_notiz_nur_mit_foto_ohne_text(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'note',
            'ev_photos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $this->charge->events()->where('type', 'note')->count());
    }

    public function test_notiz_ohne_text_und_ohne_foto_geht_nicht(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'note'])
            ->assertSessionHasErrors(['body' => 'Bitte einen Text schreiben oder ein Foto anhängen.']);
    }

    public function test_telefonnotiz_mit_foto(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'phone', 'phone_partner' => 'Herr Huber', 'body' => 'schickt Lageplan',
            'ev_photos' => [UploadedFile::fake()->image('plan.jpg')],
        ])->assertSessionHasNoErrors();

        $event = $this->charge->events()->where('type', 'phone')->firstOrFail();
        $this->assertSame('Herr Huber', $event->data['partner']);
        $this->assertCount(1, $event->data['document_ids']);
        $this->get("/chargen/{$this->charge->id}")->assertSee('Foto zur Telefonnotiz 1');
    }

    public function test_notiz_foto_muss_ein_bild_sein(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'note', 'body' => 'x',
            'ev_photos' => [UploadedFile::fake()->create('liste.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('ev_photos.0');
    }

    // ---------- Bereich "Fotos" ----------

    public function test_fotos_hinzufuegen_bleiben_fotos(): void
    {
        $this->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => 'photo',
            'files' => [UploadedFile::fake()->image('haufen.jpg'), UploadedFile::fake()->image('container.jpg')],
        ])->assertRedirect(route('chargen.show', $this->charge).'#fotos');

        $docs = Document::where('category', 'photo')->get();
        $this->assertCount(2, $docs);
        $this->assertTrue($docs->every(fn ($d) => $d->mime_type === 'image/jpeg'));
        $this->get("/chargen/{$this->charge->id}")->assertSee('Fotos (2)')->assertSee('+ Fotos hinzufügen');
    }

    public function test_ohne_fotos_hinweis_und_nur_lesen_ohne_knopf(): void
    {
        $this->get("/chargen/{$this->charge->id}")->assertSee('Noch keine Fotos.');

        $reader = User::factory()->create(['role' => 'read']);
        $this->actingAs($reader)->get("/chargen/{$this->charge->id}")->assertOk()->assertDontSee('+ Fotos hinzufügen');
    }

    // ---------- Fotografierte Dokumente -> PDF ----------

    public function test_fotografierte_ve_wird_ein_pdf_mit_einer_seite_pro_foto(): void
    {
        $this->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => 've',
            'files' => [UploadedFile::fake()->image('IMG_1.jpg', 1200, 1700), UploadedFile::fake()->image('IMG_2.png', 1700, 1200)],
        ])->assertSessionHasNoErrors();

        $docs = Document::all();
        $this->assertCount(1, $docs, 'nur das PDF, keine Fotos');
        $pdf = $docs->first();
        $this->assertSame(DocumentCategory::Ve, $pdf->category);
        $this->assertSame('application/pdf', $pdf->mime_type);
        $this->assertStringStartsWith('VE – fotografiert ', $pdf->original_name);
        $this->assertStringEndsWith('.pdf', $pdf->original_name);

        $content = Storage::disk('local')->get($pdf->path);
        $this->assertStringStartsWith('%PDF', $content);
        $this->assertSame(2, preg_match_all('#/Type\s*/Page[^s]#', $content), 'zwei Seiten');

        $this->assertTrue($this->charge->fresh()->hasDocument(DocumentCategory::Ve), 'zählt als VE');
        $this->assertSame(1, $this->charge->events()->where('body', 'like', '%aus 2 Fotos erstellt%')->count());
    }

    public function test_pdf_und_fotos_gemischt(): void
    {
        $this->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => 'analysis',
            'files' => [UploadedFile::fake()->create('pruefbericht.pdf', 50, 'application/pdf'), UploadedFile::fake()->image('seite3.jpg')],
        ])->assertSessionHasNoErrors();

        $names = Document::pluck('original_name')->all();
        $this->assertCount(2, $names);
        $this->assertContains('pruefbericht.pdf', $names);
        $this->assertCount(1, array_filter($names, fn ($n) => str_starts_with($n, 'Deklaration – fotografiert ')));
    }

    public function test_heic_bleibt_wie_es_ist(): void
    {
        $heic = UploadedFile::fake()->create('IMG_9.heic', 100, 'image/heic');
        $this->post("/chargen/{$this->charge->id}/dokumente", ['category' => 've', 'files' => [$heic]])->assertSessionHasNoErrors();

        $this->assertSame('IMG_9.heic', Document::firstOrFail()->original_name);
    }
}
