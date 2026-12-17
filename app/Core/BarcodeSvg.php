<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Bộ sinh mã vạch Code 128B dạng SVG thuần PHP (không phụ thuộc thư viện ngoài).
 * Tương thích với máy quét mã vạch USB và BarcodeDetector API trên trình duyệt.
 */
final class BarcodeSvg
{
    /** @var array<int, string> Bảng mẫu độ rộng vạch Code 128 (0..106) */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    public static function normalizeCode(string $raw): string
    {
        $clean = preg_replace('/[^0-9A-Za-z\-]/', '', trim($raw));
        return is_string($clean) ? $clean : '';
    }

    public static function renderCode128(string $text, int $barHeight = 52, int $unitWidth = 2): string
    {
        $clean = self::normalizeCode($text);
        if ($clean === '') {
            return '';
        }

        $codes = [104]; // Start Code B
        $checksum = 104;
        $len = strlen($clean);

        for ($i = 0; $i < $len; $i++) {
            $ord = ord($clean[$i]);
            if ($ord < 32 || $ord > 126) {
                continue;
            }
            $val = $ord - 32;
            $codes[] = $val;
            $checksum += $val * ($i + 1);
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop code

        $quietZone = 10 * $unitWidth;
        $x = $quietZone;
        $rects = [];

        foreach ($codes as $code) {
            $pattern = self::PATTERNS[$code] ?? '';
            $pLen = strlen($pattern);
            for ($j = 0; $j < $pLen; $j++) {
                $w = ((int) $pattern[$j]) * $unitWidth;
                if ($j % 2 === 0) {
                    $rects[] = '<rect x="' . $x . '" y="4" width="' . $w . '" height="' . $barHeight . '" fill="#0f293e"/>';
                }
                $x += $w;
            }
        }

        $totalWidth = $x + $quietZone;
        $totalHeight = $barHeight + 24;
        $label = Helpers::e($clean);

        return '<svg class="barcode-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $totalWidth . ' ' . $totalHeight . '" role="img" aria-label="Mã vạch ' . $label . '">'
            . '<rect width="' . $totalWidth . '" height="' . $totalHeight . '" fill="#ffffff"/>'
            . implode('', $rects)
            . '<text x="' . (int) ($totalWidth / 2) . '" y="' . ($barHeight + 19) . '" text-anchor="middle" font-family="Consolas, monospace" font-size="12" fill="#0f293e">' . $label . '</text>'
            . '</svg>';
    }
}
