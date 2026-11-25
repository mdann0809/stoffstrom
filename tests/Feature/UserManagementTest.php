<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Benutzerverwaltung: nur Vollzugriff, serverseitig geprüft.
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['username' => 'mike', 'name' => 'Mike']);
    }

    public function test_admin_sieht_die_benutzerliste(): void
    {
        $admin = $this->admin();
        User::factory()->driver()->create(['name' => 'Andreas Weindl']);

        $this->actingAs($admin)->get('/benutzer')
            ->assertOk()
            ->assertSee('Andreas Weindl')
            ->assertSee('Fahrer');
    }

    public function test_admin_legt_benutzer_an(): void
    {
        $this->actingAs($this->admin())->post('/benutzer', [
            'name' => 'Kurt Weindl',
            'username' => 'K.Weindl',
            'role' => 'driver',
            'password' => 'geheim123',
            'password_confirmation' => 'geheim123',
            'areas' => ['stoffstrom'],
        ])->assertRedirect('/benutzer');

        $user = User::where('username', 'k.weindl')->firstOrFail();
        $this->assertSame(Role::Driver, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('geheim123', $user->password));
    }

    public function test_benutzername_muss_eindeutig_sein(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/benutzer', [
            'name' => 'Doppelt',
            'username' => 'mike',
            'role' => 'read',
            'password' => 'geheim123',
            'password_confirmation' => 'geheim123',
        ])->assertSessionHasErrors(['username' => 'Benutzername ist schon vergeben.']);
    }

    public function test_passwort_mindestens_8_zeichen_und_bestaetigt(): void
    {
        $this->actingAs($this->admin())->post('/benutzer', [
            'name' => 'Test',
            'username' => 'test',
            'role' => 'read',
            'password' => 'kurz',
            'password_confirmation' => 'anders',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['username' => 'test']);
    }

    public function test_admin_aendert_rolle_deaktiviert_und_setzt_passwort_zurueck(): void
    {
        $admin = $this->admin();
        $other = User::factory()->readOnly()->create(['username' => 'chef']);

        $this->actingAs($admin)->put("/benutzer/{$other->id}", [
            'name' => $other->name,
            'username' => 'chef',
            'role' => 'full',
            // is_active nicht angehakt -> deaktiviert
            'password' => 'neuespasswort',
            'password_confirmation' => 'neuespasswort',
            'areas' => ['stoffstrom'],
        ])->assertRedirect('/benutzer');

        $other->refresh();
        $this->assertSame(Role::Full, $other->role);
        $this->assertFalse($other->is_active);
        $this->assertTrue(Hash::check('neuespasswort', $other->password));
    }

    public function test_leeres_passwort_beim_bearbeiten_laesst_altes_passwort(): void
    {
        $admin = $this->admin();
        $other = User::factory()->create(['username' => 'anna']);

        $this->actingAs($admin)->put("/benutzer/{$other->id}", [
            'name' => 'Anna Neu',
            'username' => 'anna',
            'role' => 'full',
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
            'areas' => ['stoffstrom'],
        ])->assertRedirect('/benutzer');

        $this->assertTrue(Hash::check('password', $other->fresh()->password));
        $this->assertSame('Anna Neu', $other->fresh()->name);
    }

    public function test_admin_kann_sich_nicht_selbst_aussperren(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put("/benutzer/{$admin->id}", [
            'name' => 'Mike',
            'username' => 'mike',
            'role' => 'read',
            'is_active' => '1',
            'areas' => ['stoffstrom'],
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->put("/benutzer/{$admin->id}", [
            'name' => 'Mike',
            'username' => 'mike',
            'role' => 'full',
            'areas' => ['stoffstrom'],
            // nicht aktiv
        ])->assertSessionHasErrors('role');

        // Auch den eigenen Stoffstrom-Zugang kann man sich nicht nehmen
        $this->actingAs($admin)->put("/benutzer/{$admin->id}", [
            'name' => 'Mike',
            'username' => 'mike',
            'role' => 'full',
            'is_active' => '1',
            'areas' => ['verfuelltagebuch'],
        ])->assertSessionHasErrors('areas');

        $admin->refresh();
        $this->assertSame(Role::Full, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->access_stoffstrom);
    }

    public function test_nur_lesen_kann_nichts_aendern_auch_nicht_ueber_direkte_adresse(): void
    {
        $reader = User::factory()->readOnly()->create();
        $other = User::factory()->create(['username' => 'anna']);

        $this->actingAs($reader)->post('/benutzer', [
            'name' => 'Hacker', 'username' => 'hacker', 'role' => 'full',
            'password' => 'geheim123', 'password_confirmation' => 'geheim123',
        ])->assertForbidden();

        $this->actingAs($reader)->put("/benutzer/{$other->id}", [
            'name' => 'X', 'username' => 'anna', 'role' => 'read',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'hacker']);
        $this->assertSame(Role::Full, $other->fresh()->role);
    }

    public function test_fahrer_kann_keine_benutzer_anlegen(): void
    {
        $driver = User::factory()->driver()->create();

        $this->actingAs($driver)->post('/benutzer', [
            'name' => 'X', 'username' => 'x123', 'role' => 'full',
            'password' => 'geheim123', 'password_confirmation' => 'geheim123',
        ])->assertForbidden();
    }

    public function test_befehl_legt_ersten_admin_an(): void
    {
        $this->artisan('stoffstrom:benutzer-anlegen')
            ->expectsQuestion('Name (z. B. Mike)', 'Mike')
            ->expectsQuestion('Benutzername zum Anmelden (nur Kleinbuchstaben, Ziffern, . _ -)', 'Mike')
            ->expectsChoice('Rolle', 'Vollzugriff', ['Vollzugriff', 'Mitarbeiter', 'Nur lesen', 'Fahrer'])
            ->expectsQuestion('Passwort (mind. 8 Zeichen, wird beim Tippen nicht angezeigt)', 'sehrgeheim')
            ->expectsQuestion('Passwort wiederholen', 'sehrgeheim')
            ->assertSuccessful();

        $user = User::where('username', 'mike')->firstOrFail();
        $this->assertSame(Role::Full, $user->role);
        $this->assertTrue(Hash::check('sehrgeheim', $user->password));
    }
}
