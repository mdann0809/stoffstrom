<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_neues_passwort_wird_gesetzt(): void
    {
        $user = User::factory()->create(['username' => 'michael']);

        $this->artisan('stoffstrom:passwort', ['benutzername' => 'Michael'])
            ->expectsQuestion('Neues Passwort (mind. 8 Zeichen, wird beim Tippen nicht angezeigt)', 'kurz')
            ->expectsOutputToContain('8')
            ->expectsQuestion('Neues Passwort (mind. 8 Zeichen, wird beim Tippen nicht angezeigt)', 'NeuesTest123')
            ->expectsQuestion('Passwort wiederholen', 'NeuesTest123')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('NeuesTest123', $user->fresh()->password));
    }

    public function test_unbekannter_benutzer(): void
    {
        $this->artisan('stoffstrom:passwort', ['benutzername' => 'niemand'])->assertFailed();
    }
}
