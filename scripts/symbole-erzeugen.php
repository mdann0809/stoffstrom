<?php
// Stoffstrom – App-Symbole (iPhone/iPad, Android, Browser-Tab) aus dem farbigen Bagger erzeugen.
// Aufruf im Projektordner:  php scripts/symbole-erzeugen.php
// Quelle: assets/bagger-farbig.webp · Ziel: public/images/*.png

$root = dirname(__DIR__);
$src = imagecreatefromwebp($root.'/assets/bagger-farbig.webp');
$w = imagesx($src);
$h = imagesy($src);

// Rand finden: alles, was nicht (fast) weiß ist
$minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $c = imagecolorat($src, $x, $y);
        if (min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255) < 235) {
            $minX = min($minX, $x); $maxX = max($maxX, $x);
            $minY = min($minY, $y); $maxY = max($maxY, $y);
        }
    }
}
$cw = $maxX - $minX + 1;
$ch = $maxY - $minY + 1;

// size = Kantenlänge, fill = Anteil der Breite, den der Bagger einnimmt
$ziele = [
    'apple-touch-icon.png'   => [180, 0.86],
    'icon-192.png'           => [192, 0.88],
    'icon-512.png'           => [512, 0.88],
    'icon-maskable-512.png'  => [512, 0.72], // Android schneidet rund/eckig zu: mehr Rand
    'favicon-64.png'         => [64, 0.98],
];

foreach ($ziele as $datei => [$size, $fill]) {
    $dst = imagecreatetruecolor($size, $size);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    $tw = (int) round($size * $fill);
    $th = (int) round($ch * $tw / $cw);
    $x = (int) round(($size - $tw) / 2);
    $y = (int) round(($size - $th) / 2);
    imagecopyresampled($dst, $src, $x, $y, $minX, $minY, $tw, $th, $cw, $ch);
    imagepng($dst, $root.'/public/images/'.$datei, 9);
    echo "$datei ({$size} px)\n";
}

// favicon.ico (manche Browser fragen direkt danach): 32 und 64 px als PNG im ICO-Container
$bilder = [];
foreach ([32, 64] as $size) {
    $dst = imagecreatetruecolor($size, $size);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    $tw = (int) round($size * 0.98);
    $th = (int) round($ch * $tw / $cw);
    imagecopyresampled($dst, $src, (int) round(($size - $tw) / 2), (int) round(($size - $th) / 2), $minX, $minY, $tw, $th, $cw, $ch);
    ob_start(); imagepng($dst, null, 9); $bilder[$size] = ob_get_clean();
}
$ico = pack('vvv', 0, 1, count($bilder));
$offset = 6 + 16 * count($bilder);
foreach ($bilder as $size => $png) {
    $ico .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($png), $offset);
    $offset += strlen($png);
}
file_put_contents($root.'/public/favicon.ico', $ico.implode('', $bilder));
echo "favicon.ico (32 + 64 px)\n";
