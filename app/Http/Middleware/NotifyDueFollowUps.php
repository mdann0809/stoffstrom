<?php

namespace App\Http\Middleware;

use App\Services\NotificationCenter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fällige Wiedervorlagen als Benachrichtigung melden (Kap. 5.8).
 * Ohne Zeitplan-Dienst (Cron): wird beim Seitenaufruf eines Nutzers mit Vollzugriff oder Mitarbeiter
 * höchstens einmal pro Stunde geprüft.
 */
class NotifyDueFollowUps
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role->canEdit() && $request->isMethod('GET')) {
            NotificationCenter::notifyDueFollowUps();
        }

        return $next($request);
    }
}
