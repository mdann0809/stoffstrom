<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\ConstructionSite;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Wunsch 13 (Mike, 25.11.2026): Rolle "Mitarbeiter", "Mein Zugang" für alle,
 * Bereiche je Benutzer (Stoffstrom / Verfülltagebuch).
 */
class AccountAndRolesTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Rolle Mitarbeiter ----------

    public function test_mitarbeiter_arbeitet_wie_vollzugriff(): void
    {
        $this->seed(MasterDataSeeder::class);
        $employee = User::factory()->employee()->create();
        $customer = Customer::create(['number' => '100850', 'name' => 'Huber Tiefbau GmbH']);
        $site = ConstructionSite::create(['customer_id' => $customer->id, 'number' => '15957', 'name' => 'Kirchfeld']);

        $this->actingAs($employee)->get(route('chargen.create'))->assertOk();
        $this->actingAs($employee)->post('/chargen', [
            'construction_site_id' => $site->id, 'material' => 'Bodenaushub', 'quantity' => 100, 'quantity_unit' => 't',
        ])->assertRedirect();
        $this->assertSame(1, Charge::count());

        $this->actingAs($employee)->get('/fahrer')->assertOk();
        $this->actingAs($employee)->get('/papierkorb')->assertOk()->assertDontSee('Endgültig löschen</button>', false);
    }

    public function test_mitarbeiter_darf_keine_benutzer_backup_archiv_endgueltig_loeschen(): void
    {
        $employee = User::factory()->employee()->create();
        $other = User::factory()->readOnly()->create(['username' => 'anna']);

        $this->actingAs($employee)->get('/benutzer')->assertForbidden();
        $this->actingAs($employee)->put("/benutzer/{$other->id}", [
            'name' => 'X', 'username' => 'anna', 'role' => 'full', 'is_active' => '1', 'areas' => ['stoffstrom'],
        ])->assertForbidden();
        $this->actingAs($employee)->get('/export')->assertForbidden();
        $this->actingAs($employee)->post('/export/backup')->assertForbidden();
        $this->actingAs($employee)->post('/export/archiv')->assertForbidden();
        $this->actingAs($employee)->delete('/papierkorb/charge/1')->assertForbidden();

        $this->actingAs($employee)->get('/verwaltung')->assertOk()
            ->assertDontSee(route('benutzer.index'))
            ->assertDontSee(route('export'))
            ->assertSee(route('mein-zugang'));
        $this->assertSame('read', $other->fresh()->role->value);
    }

    public function test_vollzugriff_kann_mitarbeiter_anlegen(): void
    {
        $this->actingAs(User::factory()->create())->post('/benutzer', [
            'name' => 'Sabine', 'username' => 'sabine', 'role' => 'employee',
            'password' => 'geheim123', 'password_confirmation' => 'geheim123',
            'areas' => ['stoffstrom', 'verfuelltagebuch'],
        ])->assertRedirect('/benutzer');

        $user = User::where('username', 'sabine')->firstOrFail();
        $this->assertSame('employee', $user->role->value);
        $this->assertTrue($user->access_stoffstrom);
        $this->assertTrue($user->access_fill_log);
    }

    // ---------- Mein Zugang ----------

    public function test_jede_rolle_aendert_eigenes_passwort(): void
    {
        foreach (['employee', 'readOnly', 'driver'] as $state) {
            $user = User::factory()->{$state}()->create();

            $this->actingAs($user)->get('/mein-zugang')->assertOk()->assertSee($user->username);
            $this->actingAs($user)->put('/mein-zugang', [
                'name' => 'Neuer Name',
                'current_password' => 'password',
                'password' => 'neuesgeheim',
                'password_confirmation' => 'neuesgeheim',
            ])->assertRedirect('/mein-zugang')->assertSessionHasNoErrors();

            $this->assertTrue(Hash::check('neuesgeheim', $user->fresh()->password), $state);
            $this->assertSame('Neuer Name', $user->fresh()->name);
        }
    }

    public function test_falsches_altes_passwort_wird_abgelehnt(): void
    {
        $user = User::factory()->readOnly()->create();

        $this->actingAs($user)->put('/mein-zugang', [
            'name' => $user->name, 'current_password' => 'falsch',
            'password' => 'neuesgeheim', 'password_confirmation' => 'neuesgeheim',
        ])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put('/mein-zugang', [
            'name' => $user->name,
            'password' => 'neuesgeheim', 'password_confirmation' => 'neuesgeheim',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_rolle_und_bereiche_lassen_sich_selbst_nicht_aendern(): void
    {
        $user = User::factory()->readOnly()->create(['username' => 'leser']);

        $this->actingAs($user)->put('/mein-zugang', [
            'name' => 'Leser', 'role' => 'full', 'username' => 'chef',
            'access_fill_log' => '1', 'areas' => ['verfuelltagebuch'],
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('read', $user->role->value);
        $this->assertSame('leser', $user->username);
        $this->assertFalse($user->access_fill_log);
    }

    public function test_nur_name_ohne_passwort_aendern(): void
    {
        $user = User::factory()->driver()->create();

        $this->actingAs($user)->put('/mein-zugang', ['name' => 'Kurt'])->assertSessionHasNoErrors();

        $this->assertSame('Kurt', $user->fresh()->name);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    // ---------- Bereiche ----------

    public function test_ohne_stoffstrom_kein_zugang(): void
    {
        $user = User::factory()->create(['username' => 'verfueller', 'access_stoffstrom' => false, 'access_fill_log' => true]);

        $this->post('/login', ['username' => 'verfueller', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Du hast keinen Zugang zu Stoffstrom. Bitte wende dich an das Büro.']);
        $this->assertGuest();

        // Schon angemeldet und Bereich entzogen: beim nächsten Aufruf abgemeldet
        $this->actingAs($user)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_mindestens_ein_bereich(): void
    {
        $this->actingAs(User::factory()->create())->post('/benutzer', [
            'name' => 'Niemand', 'username' => 'niemand', 'role' => 'read',
            'password' => 'geheim123', 'password_confirmation' => 'geheim123',
        ])->assertSessionHasErrors('areas');

        $this->assertDatabaseMissing('users', ['username' => 'niemand']);
    }

    public function test_bestehende_benutzer_behalten_stoffstrom(): void
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Alt', 'username' => 'alt', 'role' => 'full', 'is_active' => true, 'password' => Hash::make('x'),
        ]);

        $user = User::find($id);
        $this->assertTrue($user->access_stoffstrom);
        $this->assertFalse($user->access_fill_log);
        $this->assertSame('Stoffstrom', $user->areaLabels());
    }
}
