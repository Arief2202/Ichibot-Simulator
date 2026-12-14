<?php

namespace App\Support;

class ColorHelper
{
    public static function isLight(?string $hex, float $threshold = 0.58): bool
    {
        if (! $hex) {
            return false;
        }
        $clean = ltrim(trim($hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return false;
        }
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255.0;

        return $luminance >= $threshold;
    }

    public static function contrastText(?string $hex): string
    {
        return self::isLight($hex) ? '#0f172a' : '#ffffff';
    }
}
