<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class TrackSdfGenerator
{
    /**
     * Generate a Signed Distance Field (SDF) grayscale PNG from a track image.
     *
     * Encoding matches Ichibot TrackSampler:
     *   signedDistMm = (pixelValue - 128) / 4
     *   pixelValue   = clamp(round(128 + 4 * signedDistMm), 0, 255)
     *   - < 128 : inside black line / black invert zone
     *   - = 128 : exact black/white edge
     *   - > 128 : white floor / white line (colored start boxes are treated as non-black)
     *
     * @return array{width:int,height:int,elapsed_ms:int,via_cli:bool}
     */
    public function generate(
        string $sourceImagePath,
        string $outputSdfPath,
        int $widthMm,
        int $heightMm,
        float $gridMm = 2.0
    ): array {
        if (! is_file($sourceImagePath)) {
            throw new RuntimeException("File gambar track tidak ditemukan: {$sourceImagePath}");
        }

        // If GD is not enabled in the current PHP runtime (e.g. default XAMPP php.ini),
        // transparently invoke Artisan with `-d extension=gd`.
        if (! extension_loaded('gd')) {
            return $this->runViaCliWithGd($sourceImagePath, $outputSdfPath, $widthMm, $heightMm, $gridMm);
        }

        return $this->generateInProcess($sourceImagePath, $outputSdfPath, $widthMm, $heightMm, $gridMm);
    }

    public function generateInProcess(
        string $sourceImagePath,
        string $outputSdfPath,
        int $widthMm,
        int $heightMm,
        float $gridMm = 2.0
    ): array {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD tidak tersedia.');
        }

        $t0 = microtime(true);
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $src = $this->loadImage($sourceImagePath);
        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $gridMm = max(0.5, $gridMm);
        $w = max(16, (int) round($widthMm / $gridMm));
        $h = max(16, (int) round($heightMm / $gridMm));

        // Guard against oversized grids on very large dimensions
        if ($w !== $srcW || $h !== $srcH) {
            $resized = imagecreatetruecolor($w, $h);
            imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $w, $h, $srcW, $srcH);
            imagedestroy($src);
            $img = $resized;
        } else {
            $img = $src;
        }

        $isTrueColor = imageistruecolor($img);
        $total = $w * $h;

        // 1. Build binary dark mask (1 = black line / black floor, 0 = white / colored markers)
        //    Colored markers (Red/Blue/Yellow/Green start boxes) have high chroma -> ignored!
        $mask = str_repeat("\0", $total);
        $paletteCache = [];

        if (! $isTrueColor) {
            $totalColors = imagecolorstotal($img);
            for ($c = 0; $c < $totalColors; $c++) {
                $rgba = imagecolorsforindex($img, $c);
                $r = $rgba['red'];
                $g = $rgba['green'];
                $b = $rgba['blue'];
                $maxC = max($r, $g, $b);
                $minC = min($r, $g, $b);
                $paletteCache[$c] = ($maxC < 115 && ($maxC - $minC) < 48) ? "\1" : "\0";
            }
        }

        $idx = 0;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                if ($isTrueColor) {
                    $r = ($c >> 16) & 255;
                    $g = ($c >> 8) & 255;
                    $b = $c & 255;
                    $maxC = $r > $g ? ($r > $b ? $r : $b) : ($g > $b ? $g : $b);
                    if ($maxC < 115) {
                        $minC = $r < $g ? ($r < $b ? $r : $b) : ($g < $b ? $g : $b);
                        if (($maxC - $minC) < 48) {
                            $mask[$idx] = "\1";
                        }
                    }
                } else {
                    $mask[$idx] = $paletteCache[$c] ?? "\0";
                }
                $idx++;
            }
        }
        imagedestroy($img);

        // 2. Fast 2-pass Chamfer Signed Distance Transform (bounded to +-32mm)
        //    Uses integer 3-4 chamfer metric (unit=3, diag=4 -> error < 0.08 px, blazingly fast in PHP!)
        //    Max distance needed is 32mm = ceil(32 / gridMm) pixels -> max chamfer = ceil(32 / gridMm) * 3 + 6
        $maxDistPx = (int) ceil(32.0 / $gridMm) + 2;
        $inf = $maxDistPx * 3 + 12;

        // Compute unsigned distance to nearest DIFFERENT pixel (boundary distance!)
        // Boundary pixels (any pixel adjacent to opposite color) start at distance 1 (0.5 px edge offset -> 1.5 in *3 units)
        $dist = array_fill(0, $total, $inf);

        // Mark direct 4-neighbor edge transitions at half-pixel (value = 1 in *3 scale ~ 0.33px, or 2 ~ 0.67px -> exact average 0.5px!)
        // Even cleaner: mark pixels adjacent to opposite color with 2 (= 0.5 px when scaled by 3/4, wait: use scale=2 where ortho=+2, diag=+3, edge=1 -> 1/2 = 0.50 px EXACT!)
        $inf = $maxDistPx * 2 + 8;
        $dist = array_fill(0, $total, $inf);

        for ($y = 0; $y < $h; $y++) {
            $row = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $i = $row + $x;
                $m = $mask[$i];
                if (
                    ($x + 1 < $w && $mask[$i + 1] !== $m) ||
                    ($x > 0 && $mask[$i - 1] !== $m) ||
                    ($y + 1 < $h && $mask[$i + $w] !== $m) ||
                    ($y > 0 && $mask[$i - $w] !== $m)
                ) {
                    $dist[$i] = 1; // 0.5 px from boundary
                }
            }
        }

        // Forward pass (top-left -> bottom-right): ortho = +2, diag = +3 (~2.828)
        for ($y = 0; $y < $h; $y++) {
            $row = $y * $w;
            $prevRow = $row - $w;
            for ($x = 0; $x < $w; $x++) {
                $i = $row + $x;
                $d = $dist[$i];
                if ($d <= 1) {
                    continue;
                }
                if ($x > 0) {
                    $cand = $dist[$i - 1] + 2;
                    if ($cand < $d) {
                        $d = $cand;
                    }
                }
                if ($y > 0) {
                    $cand = $dist[$prevRow + $x] + 2;
                    if ($cand < $d) {
                        $d = $cand;
                    }
                    if ($x > 0) {
                        $cand = $dist[$prevRow + $x - 1] + 3;
                        if ($cand < $d) {
                            $d = $cand;
                        }
                    }
                    if ($x + 1 < $w) {
                        $cand = $dist[$prevRow + $x + 1] + 3;
                        if ($cand < $d) {
                            $d = $cand;
                        }
                    }
                }
                $dist[$i] = $d;
            }
        }

        // Backward pass (bottom-right -> top-left)
        for ($y = $h - 1; $y >= 0; $y--) {
            $row = $y * $w;
            $nextRow = $row + $w;
            for ($x = $w - 1; $x >= 0; $x--) {
                $i = $row + $x;
                $d = $dist[$i];
                if ($d <= 1) {
                    continue;
                }
                if ($x + 1 < $w) {
                    $cand = $dist[$i + 1] + 2;
                    if ($cand < $d) {
                        $d = $cand;
                    }
                }
                if ($y + 1 < $h) {
                    $cand = $dist[$nextRow + $x] + 2;
                    if ($cand < $d) {
                        $d = $cand;
                    }
                    if ($x + 1 < $w) {
                        $cand = $dist[$nextRow + $x + 1] + 3;
                        if ($cand < $d) {
                            $d = $cand;
                        }
                    }
                    if ($x > 0) {
                        $cand = $dist[$nextRow + $x - 1] + 3;
                        if ($cand < $d) {
                            $d = $cand;
                        }
                    }
                }
                $dist[$i] = $d;
            }
        }

        // 3. Encode signed distance into 8-bit grayscale palette PNG (super small file size & fast!)
        $out = imagecreate($w, $h);
        $grayPalette = [];
        for ($v = 0; $v < 256; $v++) {
            $grayPalette[$v] = imagecolorallocate($out, $v, $v, $v);
        }

        // dist[i] is in half-pixel units (distMm = (dist[i] / 2) * gridMm)
        // encoded value = 128 +/- round(4 * distMm) = 128 +/- round(2 * gridMm * dist[i])
        $scaleFactor = 2.0 * $gridMm;
        $idx = 0;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $delta = (int) round($dist[$idx] * $scaleFactor);
                if ($mask[$idx] === "\1") {
                    // Inside dark line -> negative distance (< 128)
                    $val = 128 - $delta;
                    if ($val < 0) {
                        $val = 0;
                    }
                } else {
                    // Inside white floor -> positive distance (> 128)
                    $val = 128 + $delta;
                    if ($val > 255) {
                        $val = 255;
                    }
                }
                imagesetpixel($out, $x, $y, $grayPalette[$val]);
                $idx++;
            }
        }

        $dir = dirname($outputSdfPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (! imagepng($out, $outputSdfPath, 6)) {
            imagedestroy($out);
            throw new RuntimeException("Gagal menyimpan file SDF PNG: {$outputSdfPath}");
        }
        imagedestroy($out);

        return [
            'width' => $w,
            'height' => $h,
            'elapsed_ms' => (int) round((microtime(true) - $t0) * 1000),
            'via_cli' => false,
        ];
    }

    private function loadImage(string $path)
    {
        $info = @getimagesize($path);
        if (! $info) {
            throw new RuntimeException("File bukan gambar yang valid: {$path}");
        }

        $img = match ($info[2]) {
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if (! $img) {
            throw new RuntimeException("Format gambar tidak didukung untuk generate SDF: {$path}");
        }

        return $img;
    }

    private function runViaCliWithGd(
        string $sourceImagePath,
        string $outputSdfPath,
        int $widthMm,
        int $heightMm,
        float $gridMm
    ): array {
        $t0 = microtime(true);
        $phpBin = PHP_BINARY ?: 'php';
        $artisan = base_path('artisan');

        $process = new Process([
            $phpBin,
            '-d',
            'extension=gd',
            $artisan,
            'track:generate-sdf',
            $sourceImagePath,
            $outputSdfPath,
            (string) $widthMm,
            (string) $heightMm,
            '--grid='.(string) $gridMm,
        ], base_path(), null, null, 120);

        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                'Gagal auto-generate SDF via PHP GD CLI: '.trim($process->getErrorOutput() ?: $process->getOutput())
            );
        }

        $parsed = json_decode(trim($process->getOutput()), true);

        return [
            'width' => (int) ($parsed['width'] ?? round($widthMm / $gridMm)),
            'height' => (int) ($parsed['height'] ?? round($heightMm / $gridMm)),
            'elapsed_ms' => (int) round((microtime(true) - $t0) * 1000),
            'via_cli' => true,
        ];
    }
}
