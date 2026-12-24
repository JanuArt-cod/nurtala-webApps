<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$publicDir = $root . '/public';
$iconsDir = $publicDir . '/icons';
$svgPath = $publicDir . '/favicon.svg';
$defaultSourcePng = $root . '/resources/branding/nurtala-icon-source.png';

if (! extension_loaded('gd')) {
    fwrite(STDERR, "[FAIL] Ekstensi PHP GD belum aktif. Aktifkan extension=gd di php.ini XAMPP.\n");
    exit(1);
}

if (! is_dir($iconsDir) && ! mkdir($iconsDir, 0755, true) && ! is_dir($iconsDir)) {
    fwrite(STDERR, "[FAIL] Gagal membuat folder {$iconsDir}\n");
    exit(1);
}

function findRsvgConvert(): ?string
{
    if (! function_exists('exec')) {
        return null;
    }

    $cmd = DIRECTORY_SEPARATOR === '\\'
        ? 'where rsvg-convert 2>nul'
        : 'command -v rsvg-convert 2>/dev/null';
    $out = [];
    $code = 1;
    exec($cmd, $out, $code);

    if ($code === 0 && isset($out[0]) && trim($out[0]) !== '') {
        return trim($out[0]);
    }

    return null;
}

function normalizeTrueColor(GdImage $src): GdImage
{
    if (! imageistruecolor($src)) {
        imagepalettetotruecolor($src);
    }

    $w = imagesx($src);
    $h = imagesy($src);
    $canvas = imagecreatetruecolor($w, $h);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefilledrectangle($canvas, 0, 0, $w - 1, $h - 1, $transparent);
    imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);

    return $canvas;
}

function loadMasterFromPng(string $path): GdImage
{
    $raw = @imagecreatefrompng($path);
    if (! $raw instanceof GdImage) {
        fwrite(STDERR, "[FAIL] File bukan PNG yang valid atau tidak bisa dibaca: {$path}\n");
        exit(1);
    }

    $w = imagesx($raw);
    $h = imagesy($raw);
    if ($w < 64 || $h < 64) {
        fwrite(STDERR, "[FAIL] Resolusi logo sumber terlalu kecil ({$w}x{$h}). Gunakan PNG persegi minimal 512x512.\n");
        exit(1);
    }
    if (abs($w - $h) > 2) {
        fwrite(STDERR, "[FAIL] Logo sumber harus persegi (aktual {$w}x{$h}) agar tidak gepeng saat di-resize.\n");
        exit(1);
    }
    if ($w < 512) {
        fwrite(STDERR, "[WARN] Logo sumber {$w}x{$h} lebih kecil dari 512x512; hasil 512px mungkin agak kurang tajam.\n");
    }

    return normalizeTrueColor($raw);
}

function loadMasterViaRsvg(string $bin, string $svgPath, int $size = 512): ?GdImage
{
    $tmp = tempnam(sys_get_temp_dir(), 'nurtala_master_');
    if ($tmp === false) {
        return null;
    }

    $pngTmp = $tmp . '.png';
    @unlink($tmp);

    try {
        $cmd = escapeshellarg($bin)
            . ' -w ' . $size
            . ' -h ' . $size
            . ' ' . escapeshellarg($svgPath)
            . ' -o ' . escapeshellarg($pngTmp);
        $out = [];
        $code = 1;
        exec($cmd, $out, $code);

        if ($code !== 0 || ! is_file($pngTmp) || filesize($pngTmp) === 0) {
            return null;
        }

        $raw = @imagecreatefrompng($pngTmp);

        return $raw instanceof GdImage ? normalizeTrueColor($raw) : null;
    } finally {
        @unlink($pngTmp);
    }
}

/** @return array{0:int,1:int,2:int} */
function sampleBackgroundRgb(GdImage $master): array
{
    $w = imagesx($master);
    $h = imagesy($master);

    $candidates = [
        [intdiv($w, 2), max(0, intdiv($h, 16))],
        [intdiv($w, 2), max(0, (int) round($h * 0.12))],
        [max(0, (int) round($w * 0.12)), intdiv($h, 2)],
    ];

    foreach ($candidates as [$x, $y]) {
        $rgba = imagecolorsforindex($master, imagecolorat($master, $x, $y));
        if (($rgba['alpha'] ?? 127) <= 10) {
            return [$rgba['red'], $rgba['green'], $rgba['blue']];
        }
    }

    fwrite(STDERR, "[FAIL] Tidak menemukan piksel latar solid pada logo sumber untuk background maskable/iOS.\n");
    exit(1);
}

/** @param array{0:int,1:int,2:int} $bgRgb */
function renderIcon(GdImage $master, int $size, bool $fullBleed, float $scale, array $bgRgb): string
{
    $dst = imagecreatetruecolor($size, $size);

    if ($fullBleed) {
        imagealphablending($dst, true);
        imagesavealpha($dst, false);
        $bg = imagecolorallocate($dst, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        imagefilledrectangle($dst, 0, 0, $size - 1, $size - 1, $bg);
    } else {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $size - 1, $size - 1, $transparent);
    }

    $srcW = imagesx($master);
    $srcH = imagesy($master);
    $targetW = max(1, (int) round($size * $scale));
    $targetH = max(1, (int) round($size * $scale));
    $dstX = intdiv($size - $targetW, 2);
    $dstY = intdiv($size - $targetH, 2);

    imagecopyresampled($dst, $master, $dstX, $dstY, 0, 0, $targetW, $targetH, $srcW, $srcH);

    ob_start();
    imagepng($dst, null, 9);

    return (string) ob_get_clean();
}

/** @param array<int, string> $pngFrames */
function buildIco(array $pngFrames): string
{
    $count = count($pngFrames);
    $header = pack('vvv', 0, 1, $count);
    $offset = 6 + (16 * $count);
    $dir = '';
    $body = '';

    foreach ($pngFrames as $size => $bytes) {
        $dim = $size >= 256 ? 0 : $size;
        $len = strlen($bytes);
        $dir .= pack('CCCCvvVV', $dim, $dim, 0, 0, 1, 32, $len, $offset);
        $body .= $bytes;
        $offset += $len;
    }

    return $header . $dir . $body;
}

$options = getopt('', ['source:']);
$cliSource = isset($options['source']) && is_string($options['source'])
    ? trim($options['source'])
    : null;

$master = null;
$sourceLabel = '';

if ($cliSource !== null) {
    if ($cliSource === '' || ! is_file($cliSource)) {
        fwrite(STDERR, "[FAIL] File --source tidak ditemukan: {$cliSource}\n");
        exit(1);
    }
    $master = loadMasterFromPng($cliSource);
    $sourceLabel = "png-cli ({$cliSource})";
} elseif (is_file($defaultSourcePng)) {
    $master = loadMasterFromPng($defaultSourcePng);
    $sourceLabel = 'png-master (resources/branding/nurtala-icon-source.png)';
} elseif (is_file($svgPath) && ($rsvg = findRsvgConvert()) !== null) {
    $master = loadMasterViaRsvg($rsvg, $svgPath, 512);
    if ($master instanceof GdImage) {
        $sourceLabel = 'rsvg-convert (public/favicon.svg)';
    }
}

if (! $master instanceof GdImage) {
    fwrite(
        STDERR,
        "[FAIL] Sumber logo asli tidak ditemukan.\n"
        . "Simpan icon-512.png asli ke: resources/branding/nurtala-icon-source.png\n"
        . "atau jalankan: php scripts/generate-pwa-icons.php --source=\"/path/ke/icon-512.png\"\n"
    );
    exit(1);
}

$bgRgb = sampleBackgroundRgb($master);
$bgHex = sprintf('#%02X%02X%02X', $bgRgb[0], $bgRgb[1], $bgRgb[2]);
echo "[INFO] Sumber logo: {$sourceLabel} (" . imagesx($master) . 'x' . imagesy($master) . ")\n";
echo "[INFO] Warna latar full-bleed terdeteksi: {$bgHex}\n";

$targets = [
    $publicDir . '/icons/icon-192.png' => [192, false, 1.0],
    $publicDir . '/icons/icon-512.png' => [512, false, 1.0],
    $publicDir . '/icons/icon-maskable-512.png' => [512, true, 0.86],
    $publicDir . '/apple-touch-icon.png' => [180, true, 1.0],
    $publicDir . '/favicon-32x32.png' => [32, false, 1.0],
];

foreach ($targets as $path => [$size, $fullBleed, $scale]) {
    $png = renderIcon($master, $size, $fullBleed, $scale, $bgRgb);
    if (file_put_contents($path, $png) === false) {
        fwrite(STDERR, "[FAIL] Gagal menulis {$path}\n");
        exit(1);
    }
    echo sprintf("[OK] %s (%dx%d, %d bytes)\n", str_replace($root . '/', '', $path), $size, $size, strlen($png));
}

$icoBytes = buildIco([
    16 => renderIcon($master, 16, false, 1.0, $bgRgb),
    32 => (string) file_get_contents($publicDir . '/favicon-32x32.png'),
]);

if (file_put_contents($publicDir . '/favicon.ico', $icoBytes) === false) {
    fwrite(STDERR, "[FAIL] Gagal menulis public/favicon.ico\n");
    exit(1);
}
echo sprintf("[OK] public/favicon.ico (16x16 + 32x32 PNG-in-ICO, %d bytes)\n", strlen($icoBytes));
