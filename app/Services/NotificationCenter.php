<?php

namespace App\Services;

use App\Enums\ChargeStatus;
use App\Enums\Role;
use App\Models\Charge;
use App\Models\User;
use App\Notifications\OfficeNotice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Benachrichtigungen an alle mit Vollzugriff und Mitarbeiter (Kap. 5.8): Glocke mit Zähler + Liste.
 */
class NotificationCenter
{
    public static function notifyOffice(string $title, ?string $text = null, ?string $url = null, string $kind = 'info'): void
    {
        $users = User::whereIn('role', [Role::Full->value, Role::Employee->value])->where('is_active', true)->get();
        Notification::send($users, new OfficeNotice($title, $text, $url, $kind));
    }

    /**
     * Fällige Wiedervorlagen melden – je Charge und Datum nur einmal.
     * Wird beim Seitenaufruf eines Büro-Nutzers höchstens einmal pro Stunde geprüft.
     */
    public static function notifyDueFollowUps(): int
    {
        if (! Cache::add('stoffstrom:wiedervorlagen-geprueft', true, now()->addHour())) {
            return 0;
        }

        $archived = array_map(fn (ChargeStatus $s) => $s->value, array_filter(ChargeStatus::cases(), fn ($s) => $s->isArchived()));
        $charges = Charge::with(['customer', 'constructionSite'])
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<=', today())
            ->whereNotIn('status', $archived)
            ->where(fn ($q) => $q->whereNull('follow_up_notified_on')->orWhereColumn('follow_up_notified_on', '<', 'follow_up_date'))
            ->get();

        foreach ($charges as $charge) {
            self::notifyOffice(
                "Wiedervorlage fällig: {$charge->number}",
                $charge->material.' · '.$charge->customer->nameWithNumber().' · fällig seit '.$charge->follow_up_date->format('d.m.Y'),
                route('chargen.show', $charge),
            );
            // Ohne Bearbeitungsdatum: die Meldung ist keine Bearbeitung, sonst fiele die Charge
            // aus dem Nachhaken (Handlungsbedarf, Prüfbericht A1)
            $charge->timestamps = false;
            $charge->forceFill(['follow_up_notified_on' => $charge->follow_up_date])->saveQuietly();
        }

        return $charges->count();
    }
}
