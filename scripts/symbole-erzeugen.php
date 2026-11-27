<?php
// Stoffstrom – App-Symbole (iPhone/iPad, Android, Browser-Tab) aus dem Bagger-Logo erzeugen.
// Aufruf im Projektordner:  php scripts/symbole-erzeugen.php
// Quelle: assets/bagger-blau.webp (weißer Bagger auf blauem Grund) · Ziel: public/images/*.png
// Die Hintergrundfarbe wird aus der Ecke des Bildes übernommen, Ränder werden damit aufgefüllt.

$root = dirname(__DIR__);
$src = imagecreatefromwebp($root.'/assets/bagger-blau.webp');
$w = imagesx($src);
$h = imagesy($src);

$bg = imagecolorat($src, 2, 2);
$bgR = ($bg >> 16) & 255; $bgG = ($bg >> 8) & 255; $bgB = $bg & 255;

// Rand finden: alles, was sich deutlich vom Hintergrund unterscheidet
$minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $c = imagecolorat($src, $x, $y);
        $d = abs((($c >> 16) & 255) - $bgR) + abs((($c >> 8) & 255) - $bgG) + abs(($c & 255) - $bgB);
        if ($d > 60) {
            $minX = min($minX, $x); $maxX = max($maxX, $x);
            $minY = min($minY, $y); $maxY = max($maxY, $y);
        }
    }
}
$cw = $maxX - $minX + 1;
$ch = $maxY - $minY + 1;

function symbol($src, int $size, float $fill, array $bg, array $box)
{
    [$minX, $minY, $cw, $ch] = $box;
    $dst = imagecreatetruecolor($size, $size);
    imagefill($dst, 0, 0, imagecolorallocate($dst, ...$bg));
    $tw = (int) round($size * $fill);
    $th = (int) round($ch * $tw / $cw);
    imagecopyresampled($dst, $src, (int) round(($size - $tw) / 2), (int) round(($size - $th) / 2), $minX, $minY, $tw, $th, $cw, $ch);

    return $dst;
}

$farbe = [$bgR, $bgG, $bgB];
$box = [$minX, $minY, $cw, $ch];

// size = Kantenlänge, fill = Anteil der Breite, den das Logo einnimmt
$ziele = [
    'apple-touch-icon.png'   => [180, 0.90],
    'icon-192.png'           => [192, 0.90],
    'icon-512.png'           => [512, 0.90],
    'icon-maskable-512.png'  => [512, 0.74], // Android schneidet rund/eckig zu: mehr Rand
    'favicon-64.png'         => [64, 0.98],
];

foreach ($ziele as $datei => [$size, $fill]) {
    imagepng(symbol($src, $size, $fill, $farbe, $box), $root.'/public/images/'.$datei, 9);
    echo "$datei ({$size} px)\n";
}

// favicon.ico (manche Browser fragen direkt danach): 32 und 64 px als PNG im ICO-Container
$bilder = [];
foreach ([32, 64] as $size) {
    ob_start(); imagepng(symbol($src, $size, 0.98, $farbe, $box), null, 9); $bilder[$size] = ob_get_clean();
}
$ico = pack('vvv', 0, 1, count($bilder));
$offset = 6 + 16 * count($bilder);
foreach ($bilder as $size => $png) {
    $ico .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($png), $offset);
    $offset += strlen($png);
}
file_put_contents($root.'/public/favicon.ico', $ico.implode('', $bilder));
printf("favicon.ico (32 + 64 px) · Hintergrund #%02x%02x%02x\n", $bgR, $bgG, $bgB);
