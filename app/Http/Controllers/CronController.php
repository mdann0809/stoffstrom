<?php

namespace App\Http\Controllers;

use App\Services\Backup;
use App\Services\NotificationCenter;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Nächtliche Aufgaben für den all-inkl-Cronjob (Kap. 8, Backup Ebene 1).
 * all-inkl-Cronjobs rufen eine Internetadresse auf (KAS → Tools → Cronjobs), deshalb hier
 * eine Adresse mit geheimem Schlüssel: https://stoffstrom.kwr-alex.de/cron/<CRON_TOKEN>
 */
class CronController extends Controller
{
    public function nightly(string $token): Response
    {
        $expected = (string) config('stoffstrom.cron_token');
        // Kein Schlüssel eingerichtet oder falsch -> so tun, als gäbe es die Seite nicht
        abort_if(strlen($expected) < 32 || ! hash_equals($expected, $token), 404);

        @set_time_limit(900);
        $lines = [];

        // 1. Backup + alte Backups löschen
        $path = Backup::create();
        $deleted = Backup::prune();
        $lines[] = 'Backup: '.basename($path).' ('.round(filesize($path) / 1048576, 1).' MB), alte gelöscht: '.$deleted;

        // 2. Fällige Wiedervorlagen melden (Sperre "einmal pro Stunde" aufheben)
        Cache::forget('stoffstrom:wiedervorlagen-geprueft');
        $lines[] = 'Wiedervorlagen gemeldet: '.NotificationCenter::notifyDueFollowUps();

        // 3. Liegengebliebene Archiv-Exporte aufräumen (älter als 1 Tag)
        $removed = 0;
        foreach (File::glob(storage_path('app/private/exports/*.zip')) as $file) {
            if (filemtime($file) < now()->subDay()->getTimestamp()) {
                @unlink($file);
                $removed++;
            }
        }
        $lines[] = 'Alte Export-Dateien gelöscht: '.$removed;

        Log::info('Nächtliche Aufgaben erledigt', $lines);

        return response("OK\n".implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
