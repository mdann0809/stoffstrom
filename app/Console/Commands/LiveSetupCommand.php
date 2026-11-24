<?php

namespace App\Console\Commands;

use Database\Seeders\MasterDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Erstes Einrichten auf dem Live-Server (all-inkl, per SSH):
 *   php artisan stoffstrom:live-einrichten
 *
 * Prüft PHP, Erweiterungen, .env und Datenbank, erzeugt fehlende Schlüssel,
 * legt die Tabellen an und füllt die Vorbelegung. Darf mehrfach laufen.
 */
class LiveSetupCommand extends Command
{
    protected $signature = 'stoffstrom:live-einrichten';

    protected $description = 'Live-Server prüfen und Stoffstrom einrichten (Schlüssel, Datenbank, Vorbelegung)';

    private const EXTENSIONS = ['pdo_mysql', 'mbstring', 'xml', 'dom', 'zip', 'gd', 'fileinfo', 'openssl', 'ctype', 'tokenizer'];

    private int $problems = 0;

    public function handle(): int
    {
        $this->info('Stoffstrom – Live-Einrichtung');
        $this->newLine();

        // 1. PHP und Erweiterungen
        // Laravel 13 nutzt Symfony 8 – das braucht PHP 8.4.1 oder neuer (festgestellt beim Livegang 24.11.2026)
        $this->check(version_compare(PHP_VERSION, '8.4.1', '>='), 'PHP '.PHP_VERSION, 'PHP 8.4 oder neuer nötig (im KAS bei der Subdomain und unter Tools → SSH-Zugänge die PHP-Version umstellen).');
        foreach (self::EXTENSIONS as $ext) {
            $this->check(extension_loaded($ext), "PHP-Erweiterung {$ext}", "Erweiterung {$ext} fehlt – beim all-inkl-Support nachfragen.");
        }

        // 2. .env
        $envPath = base_path('.env');
        if (! is_file($envPath)) {
            $this->error('✗ Datei .env fehlt. Bitte .env.live.example als .env kopieren und ausfüllen (siehe docs/04_Livegang.md).');

            return self::FAILURE;
        }
        if (blank(config('app.key'))) {
            $this->call('key:generate', ['--force' => true]);
            $this->line('  → App-Schlüssel erzeugt.');
        }
        if (strlen((string) env('CRON_TOKEN')) < 32) {
            $this->setEnv($envPath, 'CRON_TOKEN', Str::random(40));
            $this->line('  → Geheimer Schlüssel für die Cron-Adresse erzeugt.');
        }
        $this->check(app()->isProduction(), 'APP_ENV=production', 'In der .env APP_ENV=production setzen.');
        $this->check(! config('app.debug'), 'APP_DEBUG=false', 'In der .env APP_DEBUG=false setzen (sonst sieht jeder Fehlerdetails).');
        $this->check(str_starts_with((string) config('app.url'), 'https://'), 'APP_URL mit https://', 'In der .env APP_URL=https://… setzen.');

        // 3. Ordner beschreibbar
        foreach (['storage/app/private', 'storage/app/backups', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $path = base_path($dir);
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            $this->check(is_dir($path) && is_writable($path), "Ordner {$dir} beschreibbar", "Ordner {$dir} anlegen und beschreibbar machen.");
        }

        // 4. Datenbank
        try {
            DB::connection()->getPdo();
            $this->check(true, 'Datenbank-Verbindung ('.DB::getDriverName().')', '');
        } catch (Throwable $e) {
            $this->check(false, 'Datenbank-Verbindung', 'Keine Verbindung: Zugangsdaten DB_… in der .env prüfen. ('.$e->getMessage().')');
        }

        if ($this->problems > 0) {
            $this->newLine();
            $this->error("{$this->problems} Punkt(e) müssen erst behoben werden. Danach den Befehl noch einmal starten.");

            return self::FAILURE;
        }

        // 5. Tabellen und Vorbelegung
        $this->newLine();
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => MasterDataSeeder::class, '--force' => true]);

        // 6. Zwischenspeicher für schnelle Seiten
        $this->call('optimize');

        $this->newLine();
        $this->info('Fertig. Stoffstrom ist eingerichtet.');
        $this->line('Cron-Adresse für das nächtliche Backup (im KAS unter Tools → Cronjobs eintragen):');
        $this->line('  '.rtrim((string) config('app.url'), '/').'/cron/'.$this->readEnv($envPath, 'CRON_TOKEN'));
        $this->line('Diese Adresse geheim halten.');
        $this->newLine();
        $this->line('Nächster Schritt: entweder Daten vom PC übernehmen');
        $this->line('  php artisan stoffstrom:backup-wiederherstellen <Backup-Datei> --force');
        $this->line('oder ersten Benutzer anlegen:');
        $this->line('  php artisan stoffstrom:benutzer-anlegen');

        return self::SUCCESS;
    }

    private function check(bool $ok, string $label, string $hint): void
    {
        if ($ok) {
            $this->line("<fg=green>✓</> {$label}");

            return;
        }
        $this->problems++;
        $this->line("<fg=red>✗</> {$label}");
        if ($hint !== '') {
            $this->line("  → {$hint}");
        }
    }

    private function setEnv(string $path, string $key, string $value): void
    {
        $content = (string) file_get_contents($path);
        $line = "{$key}={$value}";
        $content = preg_match("/^{$key}=.*$/m", $content)
            ? preg_replace("/^{$key}=.*$/m", $line, $content)
            : rtrim($content)."\n{$line}\n";
        file_put_contents($path, $content);
    }

    private function readEnv(string $path, string $key): string
    {
        preg_match("/^{$key}=(.*)$/m", (string) file_get_contents($path), $m);

        return trim($m[1] ?? '', "\"' \r");
    }
}
