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
use App\Support\Mail\MsgParser;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\MsgBuilder;
use Tests\TestCase;

/**
 * Dokumente und Verlauf (Kap. 4.3 / 4.4) – inkl. E-Mails als .eml und .msg.
 */
class DocumentTest extends TestCase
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

    private function upload(array $files, string $category = 'other')
    {
        return $this->actingAs($this->admin)->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => $category,
            'files' => $files,
        ]);
    }

    // ---------- Hochladen ----------

    public function test_pdf_hochladen_liegt_ausserhalb_von_public_und_steht_im_verlauf(): void
    {
        $this->upload([UploadedFile::fake()->create('VE_Kirchfeld.pdf', 300, 'application/pdf')], 've')
            ->assertRedirect()->assertSessionHasNoErrors();

        $document = Document::firstOrFail();
        $this->assertSame(DocumentCategory::Ve, $document->category);
        $this->assertSame('VE_Kirchfeld.pdf', $document->original_name);
        $this->assertStringStartsWith('dokumente/'.$this->charge->id.'/', $document->path);
        $this->assertStringNotContainsString('VE_Kirchfeld', $document->path, 'Gespeichert unter zufälligem Namen');
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringStartsWith(storage_path('app'), config('filesystems.disks.local.root'));

        $event = $this->charge->events()->where('type', 'document')->firstOrFail();
        $this->assertStringContainsString('VE_Kirchfeld.pdf hochgeladen', $event->body);
    }

    public function test_mehrere_dateien_auf_einmal(): void
    {
        $this->upload([
            UploadedFile::fake()->image('foto1.jpg'),
            UploadedFile::fake()->image('foto2.png'),
            UploadedFile::fake()->create('liste.xlsx', 50),
        ], 'photo')->assertSessionHasNoErrors();

        $this->assertSame(3, $this->charge->documents()->count());
    }

    public function test_freigabe_linden_nach_upload_von_ve_und_analytik(): void
    {
        $this->post("/chargen/{$this->charge->id}/status", ['status' => 'released'])->assertSessionHasErrors('status');

        $this->upload([UploadedFile::fake()->create('VE.pdf', 100, 'application/pdf')], 've');
        $this->post("/chargen/{$this->charge->id}/status", ['status' => 'released'])->assertSessionHasErrors('status');

        $this->upload([UploadedFile::fake()->create('Pruefbericht.pdf', 100, 'application/pdf')], 'analysis');
        $this->post("/chargen/{$this->charge->id}/status", ['status' => 'released'])->assertSessionHasNoErrors();

        $this->assertSame(ChargeStatus::Released, $this->charge->fresh()->status);
    }

    public function test_entferntes_dokument_zaehlt_nicht_mehr(): void
    {
        $this->upload([UploadedFile::fake()->create('VE.pdf', 100, 'application/pdf')], 've');
        $document = Document::firstOrFail();

        $this->delete("/dokumente/{$document->id}")->assertRedirect();

        $this->assertSoftDeleted($document);
        $this->assertFalse($this->charge->fresh()->hasDocument(DocumentCategory::Ve));
    }

    public function test_zu_grosse_datei_wird_abgelehnt(): void
    {
        $this->upload([UploadedFile::fake()->create('riesig.pdf', 20481, 'application/pdf')])
            ->assertSessionHasErrors('files.0');
        $this->assertSame(0, Document::count());
    }

    public function test_verbotener_dateityp_wird_abgelehnt(): void
    {
        foreach (['boese.php', 'programm.exe', 'seite.html'] as $name) {
            $this->upload([UploadedFile::fake()->create($name, 1)])->assertSessionHasErrors('files.0');
        }
        $this->assertSame(0, Document::count());
    }

    // ---------- Öffnen / Rechte ----------

    public function test_dokument_oeffnen_nur_nach_login_und_nicht_fuer_fahrer(): void
    {
        $this->upload([UploadedFile::fake()->create('Analyse.pdf', 10, 'application/pdf')], 'analysis');
        $document = Document::firstOrFail();

        $this->actingAs($this->admin)->get("/dokumente/{$document->id}")->assertOk();
        $this->actingAs(User::factory()->readOnly()->create())->get("/dokumente/{$document->id}")->assertOk();
        $this->actingAs(User::factory()->driver()->create())->get("/dokumente/{$document->id}")->assertForbidden();

        auth()->logout();
        $this->get("/dokumente/{$document->id}")->assertRedirect('/login');
    }

    public function test_nur_lesen_kann_nichts_hochladen_oder_eintragen(): void
    {
        $reader = User::factory()->readOnly()->create();

        $this->actingAs($reader)->post("/chargen/{$this->charge->id}/dokumente", [
            'category' => 've', 'files' => [UploadedFile::fake()->create('VE.pdf', 10)],
        ])->assertForbidden();
        $this->actingAs($reader)->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'note', 'body' => 'X'])->assertForbidden();

        $this->assertSame(0, Document::count());
    }

    // ---------- Verlauf ----------

    public function test_notiz_und_telefonnotiz(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'note', 'body' => 'Zufahrt über Kirchfeldweg.'])
            ->assertSessionHasNoErrors();

        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'phone',
            'phone_partner' => 'Hr. Maier',
            'phone_topic' => 'Auftrag',
            'phone_at' => '2026-11-18T10:30',
            'body' => 'Auftrag kommt per Mail.',
        ])->assertSessionHasNoErrors();

        $phone = $this->charge->events()->where('type', 'phone')->firstOrFail();
        $this->assertSame('Hr. Maier', $phone->data['partner']);
        $this->assertSame('Auftrag', $phone->title);
        $this->assertSame('18.11.2026 10:30', $phone->occurred_at->format('d.m.Y H:i'));

        $this->get("/chargen/{$this->charge->id}")
            ->assertSee('Zufahrt über Kirchfeldweg.')
            ->assertSee('Telefonnotiz')
            ->assertSee('Hr. Maier');
    }

    public function test_telefonnotiz_braucht_gespraechspartner(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'phone', 'phone_partner' => '', 'body' => 'X'])
            ->assertSessionHasErrors('phone_partner');
    }

    public function test_whatsapp_screenshot_im_verlauf(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'whatsapp',
            'wa_files' => [UploadedFile::fake()->image('Screenshot_1.jpg'), UploadedFile::fake()->image('Screenshot_2.png')],
            'wa_partner' => 'Hr. Maier',
            'wa_at' => '2026-11-20T08:15',
            'body' => 'Bagger steht ab Montag.',
        ])->assertSessionHasNoErrors();

        $event = $this->charge->events()->where('type', 'whatsapp')->firstOrFail();
        $this->assertSame('Hr. Maier', $event->data['partner']);
        $this->assertCount(2, $event->data['document_ids']);
        $this->assertSame('20.11.2026 08:15', $event->occurred_at->format('d.m.Y H:i'));

        // Screenshots liegen geschützt bei den Dokumenten, ohne doppelten "Dokument"-Eintrag
        $this->assertSame(2, $this->charge->documents()->count());
        $this->assertSame(0, $this->charge->events()->where('type', 'document')->count());
        foreach ($this->charge->documents as $doc) {
            Storage::disk('local')->assertExists($doc->path);
        }

        $page = $this->get("/chargen/{$this->charge->id}")->assertSee('WhatsApp')->assertSee('Bagger steht ab Montag.');
        $page->assertSee(route('dokumente.show', $this->charge->documents->first()), false);
    }

    public function test_whatsapp_braucht_screenshot_als_bild(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'whatsapp', 'body' => 'nur Text'])
            ->assertSessionHasErrors('wa_files');
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'whatsapp', 'wa_files' => [UploadedFile::fake()->create('chat.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('wa_files.0');
        $this->assertSame(0, $this->charge->documents()->count());
    }

    /** Nur noch als Datei (Mike, 10.12.2026): von Hand abtippen geht nicht mehr */
    public function test_email_braucht_eine_datei(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", [
            'type' => 'email',
            'mail_subject' => 'AW: Entsorgung Bodenaushub',
            'body' => 'Abfuhr ab KW 49 möglich, VE folgt.',
        ])->assertSessionHasErrors('mail_file');

        $this->assertSame(0, $this->charge->events()->where('type', 'email')->count());
        $this->get("/chargen/{$this->charge->id}")->assertOk()
            ->assertSee('mail_file', false)->assertDontSee('id="mail_subject"', false);
    }

    // ---------- E-Mail-Dateien ----------

    public function test_eml_datei_wird_ausgelesen(): void
    {
        $eml = implode("\r\n", [
            'From: =?UTF-8?Q?Hr=2E_M=C3=BCller?= <mueller@example.com>',
            'To: buero@example.com',
            'Subject: =?UTF-8?Q?AW=3A_Entsorgung_Bodenaushub_Kirchfeld_=E2=80=93_Gr=C3=BC=C3=9Fe?=',
            'Date: Thu, 19 Nov 2026 15:58:00 +0100',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="XYZ"',
            '',
            '--XYZ',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            '',
            'Abfuhr ab KW 49 m=C3=B6glich, VE folgt.',
            '--XYZ',
            'Content-Type: text/html; charset=UTF-8',
            '',
            '<p>HTML-Version</p>',
            '--XYZ--',
        ]);

        $this->upload([UploadedFile::fake()->createWithContent('Mail.eml', $eml)], 'other')->assertSessionHasNoErrors();

        $event = $this->charge->events()->where('type', 'email')->firstOrFail();
        $this->assertSame('AW: Entsorgung Bodenaushub Kirchfeld – Grüße', $event->title);
        $this->assertSame('Hr. Müller <mueller@example.com>', $event->data['from']);
        $this->assertSame('Abfuhr ab KW 49 möglich, VE folgt.', $event->body);
        $this->assertSame('19.11.2026 15:58', $event->occurred_at->format('d.m.Y H:i'));
        $this->assertSame(Document::firstOrFail()->id, $event->data['document_id']);
    }

    public function test_eml_nur_html(): void
    {
        $eml = "Subject: Nur HTML\r\nContent-Type: text/html; charset=ISO-8859-1\r\n\r\n<p>Gr\xFC\xDFe aus Ortenburg</p>";

        $this->upload([UploadedFile::fake()->createWithContent('html.eml', $eml)]);

        $event = $this->charge->events()->where('type', 'email')->firstOrFail();
        $this->assertSame('Nur HTML', $event->title);
        $this->assertSame('Grüße aus Ortenburg', $event->body);
    }

    public function test_msg_datei_wird_ausgelesen(): void
    {
        $msg = MsgBuilder::build([
            '__substg1.0_0037001F' => MsgBuilder::unicode('AW: Angebot Bodenaushub – Grüße'),
            '__substg1.0_0C1A001F' => MsgBuilder::unicode('Hr. Maier'),
            '__substg1.0_5D01001F' => MsgBuilder::unicode('maier@example.com'),
            '__substg1.0_1000001F' => MsgBuilder::unicode("Hallo,\r\nder Auftrag ist erteilt.\r\nGruß Maier"),
            '__properties_version1.0' => MsgBuilder::propertiesWithDate(mktime(14, 15, 0, 11, 20, 2026)),
        ]);

        $mail = MsgParser::parse($msg);
        $this->assertNotNull($mail);
        $this->assertSame('AW: Angebot Bodenaushub – Grüße', $mail->subject);
        $this->assertSame('Hr. Maier <maier@example.com>', $mail->from);
        $this->assertSame("Hallo,\nder Auftrag ist erteilt.\nGruß Maier", $mail->text);
        $this->assertSame('20.11.2026', $mail->date->format('d.m.Y'));

        $this->upload([UploadedFile::fake()->createWithContent('Angebot.msg', $msg)], 'order')->assertSessionHasNoErrors();
        $event = $this->charge->events()->where('type', 'email')->firstOrFail();
        $this->assertSame('AW: Angebot Bodenaushub – Grüße', $event->title);
        $this->assertSame(DocumentCategory::Order, Document::firstOrFail()->category);
    }

    public function test_kaputte_msg_wird_trotzdem_gespeichert(): void
    {
        $this->upload([UploadedFile::fake()->createWithContent('kaputt.msg', 'kein echtes Outlook-Format')])
            ->assertSessionHasNoErrors();

        $event = $this->charge->events()->where('type', 'email')->firstOrFail();
        $this->assertSame('kaputt.msg', $event->title);
        $this->assertTrue($event->data['unreadable']);
        $this->assertSame(1, Document::count());
    }
}
