<?php

namespace App\Models\Concerns;

/**
 * Gemeinsame Hilfen für alles mit Adresse (street, zip, city).
 */
trait HasAddress
{
    /** z. B. "Hauptstr. 1, 94496 Ortenburg" oder "" */
    public function addressLine(): string
    {
        $place = trim(($this->zip ?? '').' '.($this->city ?? ''));

        return implode(', ', array_filter([$this->street, $place]));
    }
}
