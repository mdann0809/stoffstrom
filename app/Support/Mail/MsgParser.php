<?php

namespace App\Support\Mail;

use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

/**
 * Liest Outlook-.msg-Dateien ohne Zusatzbibliothek.
 *
 * Eine .msg-Datei ist ein "Compound File" (Microsoft-Format [MS-CFB]), in dem jede
 * Eigenschaft der Mail als eigener kleiner "Stream" liegt (Format [MS-OXMSG]), z. B.:
 *   __substg1.0_0037001F  = Betreff (Unicode)
 *   __substg1.0_0C1A001F  = Name des Absenders
 *   __substg1.0_1000001F  = Text der Mail
 *
 * Klappt das Auslesen nicht, wird die Datei trotzdem als Anhang gespeichert.
 */
class MsgParser
{
    private const NO_STREAM = 0xFFFFFFFF;

    private const END_OF_CHAIN = 0xFFFFFFFE;

    private string $data;

    private int $sectorSize;

    private int $miniSectorSize;

    private int $miniCutoff;

    /** @var int[] */
    private array $fat = [];

    /** @var int[] */
    private array $miniFat = [];

    /** @var array<int, array{name: string, type: int, left: int, right: int, child: int, start: int, size: int}> */
    private array $entries = [];

    private string $miniStream = '';

    public static function parse(string $raw): ?ParsedMail
    {
        try {
            $reader = new self($raw);

            return $reader->readMail();
        } catch (Throwable) {
            return null; // Kein gültiges .msg – dann nur als Anhang speichern
        }
    }

    private function __construct(string $raw)
    {
        if (strlen($raw) < 512 || substr($raw, 0, 8) !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            throw new RuntimeException('Keine Compound-Datei');
        }
        $this->data = $raw;
        $this->sectorSize = 1 << $this->u16(0x1E);
        $this->miniSectorSize = 1 << $this->u16(0x20);
        $this->miniCutoff = $this->u32(0x38);

        $this->readFat();
        $this->readDirectory($this->u32(0x30));
        $this->miniFat = $this->chainToInts($this->u32(0x3C));
        $root = $this->entries[0];
        $this->miniStream = $this->readChain($root['start'], $root['size']);
    }

    // ---------- Compound-Datei lesen ----------

    private function u16(int $offset): int
    {
        return unpack('v', $this->data, $offset)[1];
    }

    private function u32(int $offset): int
    {
        return unpack('V', $this->data, $offset)[1];
    }

    private function sectorOffset(int $sector): int
    {
        return ($sector + 1) * $this->sectorSize;
    }

    /** Die Sektor-Tabelle (FAT) zusammensetzen, inkl. Erweiterung (DIFAT) bei großen Dateien */
    private function readFat(): void
    {
        $fatSectors = [];
        for ($i = 0; $i < 109; $i++) {
            $sector = $this->u32(0x4C + $i * 4);
            if ($sector < self::END_OF_CHAIN - 1) {
                $fatSectors[] = $sector;
            }
        }
        $difat = $this->u32(0x44);
        $guard = 0;
        while ($difat < self::END_OF_CHAIN - 1 && $guard++ < 10000) {
            $offset = $this->sectorOffset($difat);
            $perSector = $this->sectorSize / 4 - 1;
            for ($i = 0; $i < $perSector; $i++) {
                $sector = $this->u32($offset + $i * 4);
                if ($sector < self::END_OF_CHAIN - 1) {
                    $fatSectors[] = $sector;
                }
            }
            $difat = $this->u32($offset + $perSector * 4);
        }

        foreach ($fatSectors as $sector) {
            $values = unpack('V*', substr($this->data, $this->sectorOffset($sector), $this->sectorSize));
            array_push($this->fat, ...array_values($values));
        }
    }

    /** Sektorkette ab $start als Bytes lesen */
    private function readChain(int $start, ?int $size = null): string
    {
        $out = '';
        $sector = $start;
        $guard = 0;
        while ($sector < self::END_OF_CHAIN - 1 && $guard++ < 1000000) {
            $out .= substr($this->data, $this->sectorOffset($sector), $this->sectorSize);
            $sector = $this->fat[$sector] ?? self::END_OF_CHAIN;
        }

        return $size === null ? $out : substr($out, 0, $size);
    }

    /** @return int[] */
    private function chainToInts(int $start): array
    {
        if ($start >= self::END_OF_CHAIN - 1) {
            return [];
        }
        $bytes = $this->readChain($start);

        return $bytes === '' ? [] : array_values(unpack('V*', $bytes));
    }

    private function readDirectory(int $start): void
    {
        $bytes = $this->readChain($start);
        for ($offset = 0; $offset + 128 <= strlen($bytes); $offset += 128) {
            $nameLength = unpack('v', $bytes, $offset + 64)[1];
            $name = $nameLength > 2
                ? mb_convert_encoding(substr($bytes, $offset, $nameLength - 2), 'UTF-8', 'UTF-16LE')
                : '';
            $this->entries[] = [
                'name' => $name,
                'type' => ord($bytes[$offset + 66]),
                'left' => unpack('V', $bytes, $offset + 68)[1],
                'right' => unpack('V', $bytes, $offset + 72)[1],
                'child' => unpack('V', $bytes, $offset + 76)[1],
                'start' => unpack('V', $bytes, $offset + 116)[1],
                'size' => unpack('V', $bytes, $offset + 120)[1],
            ];
        }
    }

    /** Inhalt eines Streams (kleine Streams liegen im "Mini-Stream") */
    private function streamContent(array $entry): string
    {
        if ($entry['size'] < $this->miniCutoff) {
            $out = '';
            $sector = $entry['start'];
            $guard = 0;
            while ($sector < self::END_OF_CHAIN - 1 && $guard++ < 1000000) {
                $out .= substr($this->miniStream, $sector * $this->miniSectorSize, $this->miniSectorSize);
                $sector = $this->miniFat[$sector] ?? self::END_OF_CHAIN;
            }

            return substr($out, 0, $entry['size']);
        }

        return $this->readChain($entry['start'], $entry['size']);
    }

    /**
     * Nur die direkten Einträge unter der Wurzel (die Mail selbst),
     * nicht die von Anhängen oder Empfängern.
     *
     * @return array<string, array>
     */
    private function rootStreams(): array
    {
        $streams = [];
        $stack = [$this->entries[0]['child']];
        $seen = [];
        while ($stack) {
            $index = array_pop($stack);
            if ($index === self::NO_STREAM || ! isset($this->entries[$index]) || isset($seen[$index])) {
                continue;
            }
            $seen[$index] = true;
            $entry = $this->entries[$index];
            $stack[] = $entry['left'];
            $stack[] = $entry['right'];
            if ($entry['type'] === 2) {
                $streams[strtoupper($entry['name'])] = $entry;
            }
        }

        return $streams;
    }

    // ---------- Mail-Eigenschaften ----------

    private function readMail(): ParsedMail
    {
        $streams = $this->rootStreams();

        // Eigenschaft als Text: zuerst Unicode (001F), sonst 8-Bit (001E)
        $text = function (string $tag) use ($streams): ?string {
            $unicode = '__SUBSTG1.0_'.$tag.'001F';
            $ansi = '__SUBSTG1.0_'.$tag.'001E';
            if (isset($streams[$unicode])) {
                $value = mb_convert_encoding($this->streamContent($streams[$unicode]), 'UTF-8', 'UTF-16LE');
            } elseif (isset($streams[$ansi])) {
                $value = mb_convert_encoding($this->streamContent($streams[$ansi]), 'UTF-8', 'Windows-1252');
            } else {
                return null;
            }
            $value = trim(str_replace("\0", '', $value));

            return $value === '' ? null : $value;
        };

        $senderName = $text('0C1A');
        $senderMail = $text('5D01') ?? $text('0C1F');
        $from = $senderName && $senderMail && ! str_contains($senderName, '@')
            ? "{$senderName} <{$senderMail}>"
            : ($senderName ?? $senderMail);

        $body = $text('1000');
        if ($body === null && ($html = $text('1013'))) {
            $body = EmlParser::htmlToText($html);
        }

        return new ParsedMail(
            subject: $text('0037'),
            from: $from,
            to: $text('0E04'),
            date: $this->readDate($streams),
            text: EmlParser::clean($body),
        );
    }

    /** Sendedatum aus dem Eigenschafts-Stream (feste Werte, je 16 Bytes) */
    private function readDate(array $streams): ?Carbon
    {
        $props = $streams['__PROPERTIES_VERSION1.0'] ?? null;
        if (! $props) {
            return null;
        }
        $bytes = $this->streamContent($props);
        $found = [];
        // Bei der Mail selbst beginnen die Einträge nach 32 Bytes Kopf
        for ($offset = 32; $offset + 16 <= strlen($bytes); $offset += 16) {
            $tag = unpack('V', $bytes, $offset)[1];
            if (($tag & 0xFFFF) !== 0x0040) {
                continue; // nur Datumswerte (PT_SYSTIME)
            }
            $found[$tag >> 16] = unpack('P', $bytes, $offset + 8)[1];
        }
        // 0x0039 = gesendet, 0x0E06 = zugestellt
        $filetime = $found[0x0039] ?? $found[0x0E06] ?? null;
        if (! $filetime) {
            return null;
        }
        // FILETIME = 100-ns-Schritte seit 01.01.1601
        $unix = intdiv($filetime, 10000000) - 11644473600;

        return Carbon::createFromTimestampUTC($unix)->setTimezone(config('app.timezone'));
    }
}
