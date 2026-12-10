<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Standort aus einer Eingabe lesen (Mike, 10.12.2026):
 * - Google-Maps-Link, z. B. https://www.google.com/maps/place/…/@48.61,13.22,17z/…!3d48.612!4d13.223
 *   oder https://maps.google.com/?q=48.61,13.22
 * - Kurzlink aus der Maps-App (https://maps.app.goo.gl/…): der Server fragt einmal bei Google nach,
 *   wohin der Link führt, und liest daraus die Koordinaten
 * - Koordinaten direkt: "48.612345, 13.223456" oder wie vom GPS-Knopf "GPS 48,612345 / 13,223456"
 */
class GeoPoint
{
    /** Kurzlinks, die aufgelöst werden dürfen (nur Google) */
    private const SHORT_HOSTS = ['maps.app.goo.gl', 'goo.gl', 'g.co'];

    /** @return array{0: float, 1: float}|null  [Breite, Länge] oder null, wenn nichts erkannt */
    public static function parse(?string $input): ?array
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        // Kurzlink auflösen
        $host = strtolower((string) parse_url($input, PHP_URL_HOST));
        if (in_array($host, self::SHORT_HOSTS, true)) {
            $input = self::resolve($input) ?? $input;
        }
        $text = urldecode($input);

        $patterns = [
            '/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/',                          // Markierung im Link (genauer als @)
            '/[?&](?:q|query|ll|destination|daddr)=(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/',
            '/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/',                              // Kartenmitte
            '/^(?:GPS\s*)?(-?\d{1,2}[.,]\d+)\s*(?:\/|;|,\s+|\s+)\s*(-?\d{1,3}[.,]\d+)$/i', // reine Koordinaten
            '/^(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)$/',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $lat = (float) str_replace(',', '.', $m[1]);
                $lng = (float) str_replace(',', '.', $m[2]);
                if (abs($lat) <= 90 && abs($lng) <= 180 && ($lat != 0.0 || $lng != 0.0)) {
                    return [round($lat, 7), round($lng, 7)];
                }
            }
        }

        return null;
    }

    /**
     * Standort aus dem Formularfeld (Baustein <x-standort>): leer = Standort löschen.
     * Nicht erkannt -> Fehlermeldung am Feld.
     *
     * @return array{latitude: float|null, longitude: float|null}
     */
    public static function fromRequest(\Illuminate\Http\Request $request, string $field = 'geo'): array
    {
        $input = trim((string) $request->input($field));
        if ($input === '') {
            return ['latitude' => null, 'longitude' => null];
        }
        if (mb_strlen($input) > 2000 || ! ($point = self::parse($input))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Standort nicht erkannt. Bitte einen Google-Maps-Link einfügen (Teilen → Link kopieren), Koordinaten wie „48.6123, 13.2234“ eintippen oder den GPS-Knopf nutzen.',
            ]);
        }

        return ['latitude' => $point[0], 'longitude' => $point[1]];
    }

    /** Wohin leitet der Kurzlink weiter? (höchstens 3 Sprünge, nur Google-Adressen) */
    private static function resolve(string $url): ?string
    {
        try {
            for ($i = 0; $i < 3; $i++) {
                $response = Http::withoutRedirecting()->timeout(5)->get($url);
                $next = $response->header('Location');
                if (! $next) {
                    return $url;
                }
                $url = $next;
                if (preg_match('/[@!=]-?\d{1,2}\.\d+/', urldecode($url))) {
                    return $url;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return $url;
    }

    /** Anzeige wie in Deutschland üblich: "48,61234 / 13,22345" */
    public static function label(float|string|null $lat, float|string|null $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        return str_replace('.', ',', rtrim(rtrim(number_format((float) $lat, 5, '.', ''), '0'), '.'))
            .' / '.str_replace('.', ',', rtrim(rtrim(number_format((float) $lng, 5, '.', ''), '0'), '.'));
    }

    /** Link zu Google Maps */
    public static function mapUrl(float|string|null $lat, float|string|null $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.(float) $lat.','.(float) $lng;
    }

    /** Kurzer Link fürs Bild (Steckbrief), den das Handy im Foto erkennt */
    public static function shortMapText(float|string|null $lat, float|string|null $lng): ?string
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        return 'maps.google.com/?q='.round((float) $lat, 6).','.round((float) $lng, 6);
    }
}
