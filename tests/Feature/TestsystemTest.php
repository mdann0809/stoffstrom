<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testserver (Mike, 15.12.2026): mit STOFFSTROM_TESTSYSTEM=true steht auf jeder Seite ein oranger Balken,
 * damit niemand Test und echten Betrieb verwechselt. Live (Standard) erscheint nichts.
 */
class TestsystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_ohne_balken(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('TESTSYSTEM');
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('TESTSYSTEM');
    }

    public function test_testserver_mit_balken_und_tab_titel(): void
    {
        config(['stoffstrom.testsystem' => true]);

        $this->get('/login')->assertOk()->assertSee('TESTSYSTEM')->assertSee('<title>TEST · Anmelden', false);
        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertSee('TESTSYSTEM')->assertSee('<title>TEST · ', false);
    }
}
