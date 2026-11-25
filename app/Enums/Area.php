<?php

namespace App\Enums;

/**
 * Teilbereiche der App mit eigener Adresse (Mike, 25.11.2026).
 * Pro Benutzer legt der Vollzugriff fest, welche Bereiche er nutzen darf.
 * Das Verfülltagebuch (verfuelltagebuch.kwr-alex.de) wird noch gebaut – die
 * Einstellung wird schon gespeichert.
 */
enum Area: string
{
    case Stoffstrom = 'stoffstrom';
    case FillLog = 'verfuelltagebuch';

    public function label(): string
    {
        return match ($this) {
            self::Stoffstrom => 'Stoffstrom',
            self::FillLog => 'Verfülltagebuch',
        };
    }

    /** Spalte in der Tabelle users */
    public function column(): string
    {
        return match ($this) {
            self::Stoffstrom => 'access_stoffstrom',
            self::FillLog => 'access_fill_log',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Stoffstrom => 'Chargen, Kunden, Container, Sammelhaufwerke',
            self::FillLog => 'VEs sammeln und prüfen – kommt noch, Einstellung wird schon gespeichert',
        };
    }

    /** In welchem Bereich läuft diese Anfrage? Bis das Verfülltagebuch gebaut ist: immer Stoffstrom. */
    public static function current(): self
    {
        return self::Stoffstrom;
    }
}
