<?php

namespace Tests\Support;

/**
 * Baut für Tests eine minimale Outlook-.msg-Datei (Compound File, [MS-CFB] Version 3).
 * Alle Streams liegen direkt unter der Wurzel und im Mini-Stream (wie bei echten Mails üblich).
 */
class MsgBuilder
{
    private const FREE = 0xFFFFFFFF;

    private const END = 0xFFFFFFFE;

    private const FAT_SECT = 0xFFFFFFFD;

    /** @param array<string, string> $streams Name => Inhalt (Bytes) */
    public static function build(array $streams): string
    {
        // Mini-Stream zusammensetzen (64-Byte-Blöcke)
        $mini = '';
        $miniFat = [];
        $entries = [];
        foreach ($streams as $name => $content) {
            $start = intdiv(strlen($mini), 64);
            $blocks = max(1, (int) ceil(strlen($content) / 64));
            $mini .= str_pad($content, $blocks * 64, "\0");
            for ($i = 0; $i < $blocks; $i++) {
                $miniFat[] = $i === $blocks - 1 ? self::END : $start + $i + 1;
            }
            $entries[] = ['name' => $name, 'type' => 2, 'start' => $start, 'size' => strlen($content)];
        }

        $dirCount = count($entries) + 1;
        $dirSectors = (int) ceil($dirCount / 4);
        $miniFatSectors = max(1, (int) ceil(count($miniFat) * 4 / 512));
        $miniStreamSectors = max(1, (int) ceil(strlen($mini) / 512));

        $firstDir = 1;
        $firstMiniFat = $firstDir + $dirSectors;
        $firstMiniStream = $firstMiniFat + $miniFatSectors;
        $total = $firstMiniStream + $miniStreamSectors;

        // FAT (ein Sektor reicht für bis zu 128 Sektoren)
        $fat = array_fill(0, 128, self::FREE);
        $fat[0] = self::FAT_SECT;
        $chain = function (int $first, int $count) use (&$fat) {
            for ($i = 0; $i < $count; $i++) {
                $fat[$first + $i] = $i === $count - 1 ? self::END : $first + $i + 1;
            }
        };
        $chain($firstDir, $dirSectors);
        $chain($firstMiniFat, $miniFatSectors);
        $chain($firstMiniStream, $miniStreamSectors);

        // Verzeichnis: Wurzel + Streams als rechte Geschwister-Kette
        $dir = self::dirEntry('Root Entry', 5, self::FREE, self::FREE, count($entries) ? 1 : self::FREE, $firstMiniStream, strlen($mini));
        foreach ($entries as $i => $entry) {
            $right = $i + 2 <= count($entries) ? $i + 2 : self::FREE;
            $dir .= self::dirEntry($entry['name'], 2, self::FREE, $right, self::FREE, $entry['start'], $entry['size']);
        }
        $dir = str_pad($dir, $dirSectors * 512, "\0");

        // Kopf
        $header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 16)
            .pack('vvvvv', 0x3E, 3, 0xFFFE, 9, 6)
            .str_repeat("\0", 6)
            .pack('VVVVVVVVV', 0, 1, $firstDir, 0, 4096, $firstMiniFat, $miniFatSectors, self::END, 0)
            .pack('V', 0).str_repeat(pack('V', self::FREE), 108);

        return $header
            .pack('V*', ...$fat)
            .$dir
            .str_pad(pack('V*', ...$miniFat), $miniFatSectors * 512, pack('V', self::FREE))
            .str_pad($mini, $miniStreamSectors * 512, "\0");
    }

    private static function dirEntry(string $name, int $type, int $left, int $right, int $child, int $start, int $size): string
    {
        $utf16 = mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')."\0\0";

        return str_pad($utf16, 64, "\0")
            .pack('v', strlen($utf16))
            .chr($type).chr(1)
            .pack('VVV', $left, $right, $child)
            .str_repeat("\0", 16)  // CLSID
            .pack('V', 0)          // State
            .str_repeat("\0", 16)  // Zeiten
            .pack('V', $start)
            .pack('P', $size);
    }

    /** Unicode-Text-Eigenschaft wie in Outlook */
    public static function unicode(string $text): string
    {
        return mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
    }

    /** Eigenschafts-Stream mit Sendedatum (PT_SYSTIME, Tag 0x0039) */
    public static function propertiesWithDate(int $unixTime): string
    {
        $filetime = ($unixTime + 11644473600) * 10000000;

        return str_repeat("\0", 32).pack('VV', 0x00390040, 0x06).pack('P', $filetime);
    }
}
