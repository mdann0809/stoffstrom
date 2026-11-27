<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Livegang (Stufe 4): Cron-Adresse, HTTPS/Sicherheits-Header, PWA.
 */
class LiveTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->token = str_repeat('a1B2', 10); // 40 Zeichen
        config([
            'stoffstrom.cron_token' => $this->token,
            'stoffstrom.backup.ordner' => storage_path('framework/testing/backups-'.uniqid()),
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('stoffstrom.backup.ordner'));
        parent::tearDown();
    }

    public function test_cron_adresse_macht_backup_nur_mit_richtigem_schluessel(): void
    {
        $this->get('/cron/falsch')->assertNotFound();
        $this->get('/cron/'.str_repeat('x', 40))->assertNotFound();
        $this->assertSame([], glob(config('stoffstrom.backup.ordner').'/*.zip') ?: []);

        $this->get('/cron/'.$this->token)->assertOk()->assertSee('Backup: stoffstrom-backup-');
        $this->assertCount(1, glob(config('stoffstrom.backup.ordner').'/*.zip'));
    }

    public function test_cron_ohne_eingerichteten_schluessel_abgeschaltet(): void
    {
        config(['stoffstrom.cron_token' => '']);
        $this->get('/cron/'.$this->token)->assertNotFound();
        config(['stoffstrom.cron_token' => 'kurz']);
        $this->get('/cron/kurz')->assertNotFound(); // zu kurzer Schlüssel gilt nicht
    }

    public function test_sicherheits_header(): void
    {
        $this->get('/login')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'same-origin');
    }

    public function test_live_nur_https(): void
    {
        $this->app['env'] = 'production';
        $this->get('http://stoffstrom.kwr-alex.de/login')->assertRedirect('https://stoffstrom.kwr-alex.de/login');
        $this->get('https://stoffstrom.kwr-alex.de/login')->assertOk()->assertHeader('Strict-Transport-Security');
    }

    public function test_pwa_manifest_und_icons(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('Stoffstrom', $manifest['short_name']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim(strtok($icon['src'], '?'), '/')));
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));

        $this->actingAs(User::factory()->create())->get('/')->assertSee('rel="manifest"', false);
    }
}
