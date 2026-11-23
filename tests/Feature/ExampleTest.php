<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_die_login_seite_ist_erreichbar(): void
    {
        $this->get('/login')->assertOk()->assertSee('Anmelden');
    }
}
