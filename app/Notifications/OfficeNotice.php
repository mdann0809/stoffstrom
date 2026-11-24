<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Hinweis in der App (Glocke) für das Büro (Kap. 5.8).
 * Läuft über den "database"-Kanal. E-Mail lässt sich später ergänzen:
 * in via() 'mail' hinzufügen und eine toMail()-Methode schreiben.
 */
class OfficeNotice extends Notification
{
    /**
     * @param  string  $kind  info | warn
     */
    public function __construct(
        public string $title,
        public ?string $text = null,
        public ?string $url = null,
        public string $kind = 'info',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'text' => $this->text,
            'url' => $this->url,
            'kind' => $this->kind,
        ];
    }
}
