<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Vẽ biểu đồ cột dạng SVG thuần PHP (không cần JavaScript, tương thích CSP style-src 'self').
 * Màu sắc lấy từ class CSS nên tự đổi theo chế độ sáng / tối.
 */
final class SvgBarChart
{
    /**
     * @param array<int, array{label: string, value: int}> $points
     */
    public static function render(array $points, string $ariaLabel, string $unit = ''): string
    {
        if ($points === []) {
            return '';
        }

        $width = 760;
        $height = 260;
        $padLeft = 40;
        $padRight = 12;
        $padTop = 22;
        $padBottom = 42;
        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;

        $max = 0;
        foreach ($points as $p) {
            $max = max($max, (int) $p['value']);
        }
        $scaleMax = self::niceMax($max);

        $parts = [];
        // Lưới ngang + nhãn trục Y (4 vạch)
        for ($i = 0; $i <= 4; $i++) {
            $val = (int) round($scaleMax * $i / 4);
            $y = $padTop + $plotH - ($plotH * $i / 4);
            $parts[] = '<line class="rc-grid" x1="' . $padLeft . '" y1="' . self::n($y) . '" x2="' . ($width - $padRight) . '" y2="' . self::n($y) . '"/>';
            $parts[] = '<text class="rc-axis" x="' . ($padLeft - 6) . '" y="' . self::n($y + 4) . '" text-anchor="end">' . $val . '</text>';
        }

        $count = count($points);
        $slot = $plotW / $count;
        $barW = max(4.0, min(48.0, $slot * 0.62));
        $labelEvery = $count > 12 ? 2 : 1;

        foreach (array_values($points) as $i => $p) {
            $value = max(0, (int) $p['value']);
            $barH = $scaleMax > 0 ? $plotH * $value / $scaleMax : 0;
            $x = $padLeft + $slot * $i + ($slot - $barW) / 2;
            $y = $padTop + $plotH - $barH;
            $cx = $x + $barW / 2;
            $label = Helpers::e($p['label']);
            $tip = $label . ': ' . $value . ($unit !== '' ? ' ' . Helpers::e($unit) : '');

            $parts[] = '<g class="rc-item"><title>' . $tip . '</title>'
                . '<rect class="rc-bar" x="' . self::n($x) . '" y="' . self::n($y) . '" width="' . self::n($barW) . '" height="' . self::n($barH) . '" rx="3"/>'
                . ($value > 0 ? '<text class="rc-value" x="' . self::n($cx) . '" y="' . self::n($y - 5) . '" text-anchor="middle">' . $value . '</text>' : '')
                . '</g>';
            if ($i % $labelEvery === 0) {
                $parts[] = '<text class="rc-axis" x="' . self::n($cx) . '" y="' . ($height - $padBottom + 18) . '" text-anchor="middle">' . $label . '</text>';
            }
        }

        $parts[] = '<line class="rc-baseline" x1="' . $padLeft . '" y1="' . ($padTop + $plotH) . '" x2="' . ($width - $padRight) . '" y2="' . ($padTop + $plotH) . '"/>';

        return '<svg class="report-chart" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="' . Helpers::e($ariaLabel) . '">'
            . implode('', $parts)
            . '</svg>';
    }

    /** Làm tròn giá trị lớn nhất của trục Y lên số "đẹp" chia hết cho 4. */
    public static function niceMax(int $max): int
    {
        if ($max <= 4) {
            return 4;
        }
        // Bước vạch = số "đẹp" nhỏ nhất (1, 2, 5 × 10^k) sao cho 4 bước phủ được $max
        $rawStep = $max / 4;
        $magnitude = 10 ** (int) floor(log10($rawStep));
        foreach ([1, 2, 5, 10] as $mult) {
            $step = $magnitude * $mult;
            if ($step >= $rawStep) {
                return (int) ($step * 4);
            }
        }
        return (int) ($magnitude * 40);
    }

    private static function n(float|int $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
    }
}
