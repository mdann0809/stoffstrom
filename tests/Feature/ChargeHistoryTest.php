<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Enums\DocumentCategory;
use App\Models\AuditLog;
use App\Models\Charge;
use App\Models\ChargeEvent;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\User;
use App\Services\ChargeRules;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Wünsche 6 und 8 (Mike, 25.11.2026):
 * Status-Häkchen beim Hochladen und selbst geschriebene Verlaufseinträge löschen.
 */
class ChargeHistoryTest extends TestCase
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

    private function upload(string $category, bool $setStatus)
    {
        return $this->actingAs($this->admin)->post("/chargen/{$this->charge->id}/dokumente", array_filter([
            'category' => $category,
            'files' => [UploadedFile::fake()->create($category.'.pdf', 100, 'application/pdf')],
            'set_status' => $setStatus ? '1' : null,
        ]));
    }

    private function setStatus(ChargeStatus $status): void
    {
        $this->charge->status = $status;
        $this->charge->save();
    }

    // ---------- Wunsch 6: Status beim Hochladen ----------

    public function test_mit_haekchen_rueckt_der_status_vor(): void
    {
        $this->upload('disposer_offer', true)->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'Status geändert: Anfall → Angebot Entsorger'));

        $this->assertSame(ChargeStatus::DisposerOffer, $this->charge->fresh()->status);
        $event = $this->charge->events()->where('type', 'status')->firstOrFail();
        $this->assertSame('Nach Hochladen', $event->title);
    }

    public function test_kosten_der_deklaration_aendern_den_status_nie(): void
    {
        // Ohne Datei taucht die Zeile nur in der Auswahl auf, nicht in der Checkliste
        $label = 'Kosten Deklaration / Analytik';
        $this->assertSame(1, substr_count($this->get("/chargen/{$this->charge->id}")->getContent(), $label));

        // Selbst mit gesetztem Häkchen: kein Statuswechsel, und es zählt nicht als Analytik
        $this->upload('analysis_cost', true)->assertSessionHasNoErrors();
        $charge = $this->charge->fresh();
        $this->assertSame(ChargeStatus::Arising, $charge->status);
        $this->assertFalse($charge->hasDocument(\App\Enums\DocumentCategory::Analysis));
        $this->assertGreaterThan(1, substr_count($this->get("/chargen/{$this->charge->id}")->getContent(), $label));
    }

    public function test_ohne_haekchen_bleibt_der_status(): void
    {
        $this->upload('disposer_offer', false)->assertSessionHasNoErrors();

        $this->assertSame(ChargeStatus::Arising, $this->charge->fresh()->status);
    }

    public function test_nur_vorwaerts_nie_zurueck(): void
    {
        $this->setStatus(ChargeStatus::Ordered);

        $this->upload('analysis', true);

        $this->assertSame(ChargeStatus::Ordered, $this->charge->fresh()->status);
        $this->assertNull(ChargeRules::uploadStatusOffer($this->charge->fresh(), DocumentCategory::Offer));
    }

    public function test_entsorgungsnachweis_aendert_den_status_nicht(): void
    {
        $this->assertNull(DocumentCategory::DisposalProof->statusAfterUpload());

        $this->upload('disposal_proof', true);

        $this->assertSame(ChargeStatus::Arising, $this->charge->fresh()->status);
    }

    public function test_ve_gibt_nur_frei_wenn_alles_andere_da_ist(): void
    {
        $this->setStatus(ChargeStatus::Ordered);

        // Grube Linden braucht auch eine Analytik: VE allein reicht nicht
        $offer = ChargeRules::uploadStatusOffer($this->charge->fresh(), DocumentCategory::Ve);
        $this->assertSame(ChargeStatus::Released, $offer['status']);
        $this->assertStringContainsString('Deklaration / Analytik fehlt', $offer['blocked']);
        $this->assertStringNotContainsString('VE', $offer['blocked'], 'Die VE kommt ja gerade');

        $this->upload('ve', true)->assertSessionHas('status', fn ($m) => str_contains($m, 'Status nicht geändert'));
        $this->assertSame(ChargeStatus::Ordered, $this->charge->fresh()->status);

        // Mit Analytik geht es
        $this->upload('analysis', false);
        $this->assertNull(ChargeRules::uploadStatusOffer($this->charge->fresh(), DocumentCategory::Ve)['blocked']);
        $this->upload('ve', true);
        $this->assertSame(ChargeStatus::Released, $this->charge->fresh()->status);
    }

    public function test_kein_angebot_fuer_entfallene_schritte_und_bei_nicht_beauftragt(): void
    {
        $this->charge->update(['greenfield' => true]);
        $this->assertNull(ChargeRules::uploadStatusOffer($this->charge->fresh(), DocumentCategory::Analysis));

        $this->setStatus(ChargeStatus::NotOrdered);
        $this->assertNull(ChargeRules::uploadStatusOffer($this->charge->fresh(), DocumentCategory::Order));
    }

    public function test_charge_seite_zeigt_status_fenster_und_haekchen(): void
    {
        $this->get("/chargen/{$this->charge->id}")
            ->assertOk()
            ->assertSee('data-klappfenster', false)
            ->assertSee('data-status-angebot', false)
            ->assertSee('Angebot Entsorger');
    }

    // ---------- Wunsch 8: Verlaufseintrag löschen ----------

    public function test_notiz_loeschen_hinterlaesst_vermerk_und_protokoll(): void
    {
        $this->post("/chargen/{$this->charge->id}/verlauf", ['type' => 'note', 'body' => 'Kunde ruft morgen zurück'])
            ->assertSessionHasNoErrors();
        $note = ChargeEvent::where('type', 'note')->firstOrFail();

        $other = User::factory()->create(['username' => 'anna', 'name' => 'Anna']);
        $this->actingAs($other)->delete("/chargen/{$this->charge->id}/verlauf/{$note->id}")
            ->assertRedirect()->assertSessionHas('status', 'Notiz wurde gelöscht.');

        $this->assertDatabaseMissing('charge_events', ['id' => $note->id]);

        $vermerk = $this->charge->events()->where('type', 'system')->where('title', 'Notiz gelöscht')->firstOrFail();
        $this->assertSame($other->id, $vermerk->user_id);

        $log = AuditLog::where('event', 'event_deleted')->firstOrFail();
        $this->assertSame($this->charge->id, (int) $log->auditable_id);
        $this->assertSame($other->id, $log->user_id);
        $this->assertSame('Kunde ruft morgen zurück', $log->changes['content'][1]);

        $this->get("/protokoll/charge/{$this->charge->id}")->assertOk()
            ->assertSee('Verlaufseintrag gelöscht')
            ->assertSee('Kunde ruft morgen zurück');
    }

    public function test_automatische_eintraege_lassen_sich_nicht_loeschen(): void
    {
        $status = $this->charge->logEvent('status', null, null, ['from' => 'arising', 'to' => 'sampling']);

        $this->delete("/chargen/{$this->charge->id}/verlauf/{$status->id}")->assertNotFound();
        $this->assertDatabaseHas('charge_events', ['id' => $status->id]);
    }

    public function test_nur_lesen_darf_nicht_loeschen(): void
    {
        $note = $this->charge->logEvent('note', null, 'Vermerk');

        $this->actingAs(User::factory()->readOnly()->create())
            ->delete("/chargen/{$this->charge->id}/verlauf/{$note->id}")
            ->assertForbidden();
        $this->assertDatabaseHas('charge_events', ['id' => $note->id]);
    }
}
