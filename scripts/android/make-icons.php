<?php
/**
 * Generates the Android launcher icons, adaptive foregrounds, splash logo and
 * in-app logo from assets-src/icon-1024.jpg using GD.
 *
 * Run:  C:\xampp\php\php.exe scripts\android\make-icons.php
 */
$root = dirname(__DIR__, 2);
$src = $root . '/android-app/assets-src/icon-1024.jpg';
if (! is_file($src)) {
    fwrite(STDERR, "Missing source icon: $src\n");
    exit(1);
}
$res = $root . '/android-app/android/app/src/main/res';
$wwwImg = $root . '/android-app/www/img';
@mkdir($wwwImg, 0775, true);

$source = imagecreatefromjpeg($src);
$size = imagesx($source);
$radiusRatio = 0.225;

/** Build a square PNG (size px) with the icon clipped to a rounded square or circle and transparent outside. */
function renderIcon($source, int $out, float $radiusRatio, bool $circle, float $insetRatio = 0.0): GdImage
{
    $src = imagesx($source);
    $canvas = imagecreatetruecolor($out, $out);
    imagesavealpha($canvas, true);
    imagealphablending($canvas, false);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefill($canvas, 0, 0, $transparent);

    $inner = (int) round($out * (1 - 2 * $insetRatio));
    $off = (int) round(($out - $inner) / 2);
    $scaled = imagecreatetruecolor($inner, $inner);
    imagealphablending($scaled, false);
    imagecopyresampled($scaled, $source, 0, 0, 0, 0, $inner, $inner, $src, $src);

    $r = $circle ? $inner / 2 : $inner * $radiusRatio;
    $w = $inner;
    for ($y = 0; $y < $w; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $inside = true;
            if ($circle) {
                $dx = $x + 0.5 - $w / 2;
                $dy = $y + 0.5 - $w / 2;
                $inside = ($dx * $dx + $dy * $dy) <= ($w / 2) * ($w / 2);
            } else {
                $cx = min(max($x + 0.5, $r), $w - $r);
                $cy = min(max($y + 0.5, $r), $w - $r);
                $dx = $x + 0.5 - $cx;
                $dy = $y + 0.5 - $cy;
                $inside = ($dx * $dx + $dy * $dy) <= $r * $r;
            }
            if (! $inside) {
                continue;
            }
            $rgb = imagecolorat($scaled, $x, $y);
            $a = ($rgb >> 24) & 0x7F;
            $col = imagecolorallocatealpha($canvas, ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF, $a);
            imagesetpixel($canvas, $off + $x, $off + $y, $col);
        }
    }
    imagedestroy($scaled);

    return $canvas;
}

$densities = ['mdpi' => 1, 'hdpi' => 1.5, 'xhdpi' => 2, 'xxhdpi' => 3, 'xxxhdpi' => 4];

foreach ($densities as $density => $scale) {
    $dir = $res . '/mipmap-' . $density;
    @mkdir($dir, 0775, true);

    $legacy = (int) round(48 * $scale);
    imagepng(renderIcon($source, $legacy, $radiusRatio, false), $dir . '/ic_launcher.png');
    imagepng(renderIcon($source, $legacy, $radiusRatio, true), $dir . '/ic_launcher_round.png');

    // Adaptive icon foreground: 108dp canvas, artwork inside the 66dp safe zone.
    $fgSize = (int) round(108 * $scale);
    $fg = imagecreatetruecolor($fgSize, $fgSize);
    imagesavealpha($fg, true);
    imagealphablending($fg, false);
    imagefill($fg, 0, 0, imagecolorallocatealpha($fg, 0, 0, 0, 127));
    $artSize = (int) round($fgSize * 0.58);
    $art = renderIcon($source, $artSize, $radiusRatio, false);
    imagealphablending($fg, true);
    imagecopy($fg, $art, (int) ((($fgSize - $artSize) / 2)), (int) ((($fgSize - $artSize) / 2)), 0, 0, $artSize, $artSize);
    imagepng($fg, $dir . '/ic_launcher_foreground.png');
    imagedestroy($art);
    imagedestroy($fg);
}

// Splash logo (drawable-nodpi) and in-app logo.
@mkdir($res . '/drawable-nodpi', 0775, true);
imagepng(renderIcon($source, 512, $radiusRatio, false), $res . '/drawable-nodpi/splash_logo.png');
imagepng(renderIcon($source, 256, $radiusRatio, false), $wwwImg . '/logo.png');
imagepng(renderIcon($source, 512, $radiusRatio, false), $root . '/android-app/assets-src/icon-512.png');
imagepng(renderIcon($source, 192, $radiusRatio, false), $wwwImg . '/icon-192.png');

echo "Icons generated in $res\n";
