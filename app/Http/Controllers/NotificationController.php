<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Benachrichtigungen (Glocke) für Vollzugriff und Mitarbeiter (Kap. 5.8).
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('benachrichtigungen.index', [
            'notifications' => $request->user()->notifications()->latest()->limit(100)->get(),
        ]);
    }

    /** Öffnen: als gelesen markieren und zum Ziel springen */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        $url = $notification->data['url'] ?? null;

        // Nur Adressen dieser App öffnen
        return $url && str_starts_with($url, url('/'))
            ? redirect()->to($url)
            : redirect()->route('benachrichtigungen');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('benachrichtigungen')->with('status', 'Alle Benachrichtigungen als gelesen markiert.');
    }
}
