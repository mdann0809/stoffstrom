<?php

namespace App\Support\Mail;

use Illuminate\Support\Carbon;
use Throwable;

/**
 * Liest .eml-Dateien (Standard-E-Mail-Format) ohne Zusatzbibliothek:
 * Betreff, Absender, Empfänger, Datum und den reinen Text.
 * Bei HTML-only-Mails wird der HTML-Text in reinen Text umgewandelt.
 */
class EmlParser
{
    public static function parse(string $raw): ParsedMail
    {
        [$headerBlock, $body] = self::splitHeaderBody($raw);
        $headers = self::parseHeaders($headerBlock);

        return new ParsedMail(
            subject: self::decodeHeader($headers['subject'] ?? null),
            from: self::decodeHeader($headers['from'] ?? null),
            to: self::decodeHeader($headers['to'] ?? null),
            date: self::parseDate($headers['date'] ?? null),
            text: self::extractText($headers, $body),
        );
    }

    /** Kopf und Inhalt trennen (erste Leerzeile) */
    private static function splitHeaderBody(string $raw): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        $pos = strpos($raw, "\n\n");

        return $pos === false ? [$raw, ''] : [substr($raw, 0, $pos), substr($raw, $pos + 2)];
    }

    /** Kopfzeilen lesen; Folgezeilen (mit Leerzeichen am Anfang) gehören zur vorigen */
    private static function parseHeaders(string $block): array
    {
        $headers = [];
        $current = null;
        foreach (explode("\n", $block) as $line) {
            if ($current !== null && ($line !== '' && ($line[0] === ' ' || $line[0] === "\t"))) {
                $headers[$current] .= ' '.trim($line);

                continue;
            }
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $current = strtolower(trim($name));
                // Bei doppelten Kopfzeilen zählt die erste
                $headers[$current] ??= trim($value);
                if ($headers[$current] !== trim($value)) {
                    $current = '__ignored';
                    $headers['__ignored'] = '';
                }
            }
        }

        return $headers;
    }

    /** "=?UTF-8?Q?Gr=C3=BC=C3=9Fe?=" -> "Grüße" */
    public static function decodeHeader(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
        if ($decoded === false) {
            $decoded = mb_decode_mimeheader($value);
        }

        return trim(self::toUtf8($decoded));
    }

    private static function parseDate(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }
        try {
            // Kommentare wie "(CET)" entfernen
            return Carbon::parse(trim(preg_replace('/\(.*?\)/', '', $value)))->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    /** Text aus dem Inhalt holen, auch aus mehrteiligen Mails (multipart) */
    private static function extractText(array $headers, string $body, int $depth = 0): ?string
    {
        $contentType = strtolower($headers['content-type'] ?? 'text/plain');

        if (str_starts_with($contentType, 'multipart/') && $depth < 5) {
            if (! preg_match('/boundary="?([^";]+)"?/i', $headers['content-type'] ?? '', $m)) {
                return null;
            }
            $parts = explode('--'.$m[1], $body);
            $plain = null;
            $html = null;
            foreach ($parts as $part) {
                $part = ltrim($part, "\n");
                if ($part === '' || str_starts_with($part, '--')) {
                    continue;
                }
                [$partHeaderBlock, $partBody] = self::splitHeaderBody($part);
                $partHeaders = self::parseHeaders($partHeaderBlock);
                $partType = strtolower($partHeaders['content-type'] ?? 'text/plain');
                $disposition = strtolower($partHeaders['content-disposition'] ?? '');
                if (str_contains($disposition, 'attachment')) {
                    continue;
                }
                if (str_starts_with($partType, 'multipart/')) {
                    $plain ??= self::extractText($partHeaders, $partBody, $depth + 1);
                } elseif (str_starts_with($partType, 'text/plain')) {
                    $plain ??= self::decodeBody($partBody, $partHeaders);
                } elseif (str_starts_with($partType, 'text/html')) {
                    $html ??= self::decodeBody($partBody, $partHeaders);
                }
            }

            return self::clean($plain ?? ($html !== null ? self::htmlToText($html) : null));
        }

        $text = self::decodeBody($body, $headers);
        if (str_starts_with($contentType, 'text/html')) {
            $text = self::htmlToText($text);
        }

        return self::clean($text);
    }

    private static function decodeBody(string $body, array $headers): string
    {
        $encoding = strtolower(trim($headers['content-transfer-encoding'] ?? '7bit'));
        $body = match ($encoding) {
            'base64' => (string) base64_decode(preg_replace('/\s+/', '', $body)),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };

        $charset = 'UTF-8';
        if (preg_match('/charset="?([^";\s]+)"?/i', $headers['content-type'] ?? '', $m)) {
            $charset = strtoupper($m[1]);
        }

        return self::toUtf8($body, $charset);
    }

    private static function toUtf8(string $text, string $charset = 'UTF-8'): string
    {
        if ($charset !== 'UTF-8' && $charset !== 'UTF8') {
            $converted = @mb_convert_encoding($text, 'UTF-8', $charset);
            if (is_string($converted)) {
                return $converted;
            }
        }

        return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }

    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>|</p>|</div>|</tr>|</li>#i', "\n", $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Leerzeilen zusammenfassen, auf sinnvolle Länge kürzen */
    public static function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace("/[ \t]+\n/", "\n", $text);
        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text));

        return $text === '' ? null : mb_substr($text, 0, 20000);
    }
}
