<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Anmeldung und Rollen (Abnahme-Checkliste: Login, falsches Passwort, Rechte).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_nicht_angemeldet_wird_zur_login_seite_umgeleitet(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/benutzer')->assertRedirect('/login');
    }

    public function test_anmeldung_mit_benutzername_und_passwort(): void
    {
        $user = User::factory()->create(['username' => 'mike']);

        $this->post('/login', ['username' => 'mike', 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_benutzername_gross_geschrieben_funktioniert_auch(): void
    {
        User::factory()->create(['username' => 'mike']);

        $this->post('/login', ['username' => ' Mike ', 'password' => 'password']);

        $this->assertAuthenticated();
    }

    public function test_falsches_passwort_wird_abgelehnt(): void
    {
        User::factory()->create(['username' => 'mike']);

        $this->from('/login')
            ->post('/login', ['username' => 'mike', 'password' => 'falsch'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Benutzername oder Passwort ist falsch.']);

        $this->assertGuest();
    }

    public function test_deaktivierter_benutzer_kann_sich_nicht_anmelden(): void
    {
        User::factory()->inactive()->create(['username' => 'alt']);

        $this->post('/login', ['username' => 'alt', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_nach_5_fehlversuchen_wird_gesperrt(): void
    {
        User::factory()->create(['username' => 'mike']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'mike', 'password' => 'falsch']);
        }

        // Auch mit richtigem Passwort jetzt gesperrt
        $this->post('/login', ['username' => 'mike', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertStringContainsString('Zu viele Anmeldeversuche', session('errors')->first('username'));
    }

    public function test_abmelden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_deaktivierter_benutzer_wird_beim_naechsten_klick_abgemeldet(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user->fresh())->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_fahrer_landet_im_fahrer_bereich(): void
    {
        User::factory()->driver()->create(['username' => 'k.weindl']);

        $this->post('/login', ['username' => 'k.weindl', 'password' => 'password'])
            ->assertRedirect('/fahrer');

        $this->get('/')->assertRedirect('/fahrer');
        $this->get('/fahrer')->assertOk()->assertSee('Container')->assertSee('Beim Kunden');
    }

    public function test_fahrer_kommt_nicht_in_die_benutzerverwaltung(): void
    {
        $driver = User::factory()->driver()->create();

        $this->actingAs($driver)->get('/benutzer')->assertForbidden();
    }

    public function test_nur_lesen_sieht_startseite_aber_keine_benutzerverwaltung(): void
    {
        $reader = User::factory()->readOnly()->create();

        $this->actingAs($reader)->get('/')->assertOk()->assertDontSee('Benutzer</a>', false);
        $this->actingAs($reader)->get('/benutzer')->assertForbidden();
        $this->actingAs($reader)->get('/benutzer/create')->assertForbidden();
    }
}
