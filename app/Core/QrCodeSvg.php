<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Bộ sinh mã QR (ISO/IEC 18004, Byte Mode UTF-8, ECC Level L) dạng SVG thuần PHP.
 * Không phụ thuộc thư viện ngoài; tương thích với camera điện thoại và các ứng dụng quét mã.
 */
final class QrCodeSvg
{
    /**
     * Bảng cấu hình ECC Level L cho Version 1..15:
     * [totalDataCodewords, ecCodewordsPerBlock, group1Blocks, group1DataCW, group2Blocks, group2DataCW]
     */
    private const VERSION_TABLE = [
        1  => [19, 7, 1, 19, 0, 0],
        2  => [34, 10, 1, 34, 0, 0],
        3  => [55, 15, 1, 55, 0, 0],
        4  => [80, 20, 1, 80, 0, 0],
        5  => [108, 26, 1, 108, 0, 0],
        6  => [136, 18, 2, 68, 0, 0],
        7  => [156, 20, 2, 78, 0, 0],
        8  => [194, 24, 2, 97, 0, 0],
        9  => [232, 30, 2, 116, 0, 0],
        10 => [274, 18, 2, 68, 2, 69],
        11 => [324, 20, 4, 81, 0, 0],
        12 => [370, 24, 2, 92, 2, 93],
        13 => [428, 26, 4, 107, 0, 0],
        14 => [461, 30, 3, 115, 1, 116],
        15 => [523, 22, 5, 87, 1, 88],
    ];

    /** Vị trí alignment pattern theo Version 1..15 */
    private const ALIGNMENT_POS = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
        11 => [6, 30, 54],
        12 => [6, 32, 58],
        13 => [6, 34, 62],
        14 => [6, 26, 46, 66],
        15 => [6, 26, 48, 70],
    ];

    public static function render(string $text, int $moduleSize = 4, int $quietZone = 4): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $bytes = array_values(unpack('C*', $text) ?: []);
        $byteLen = count($bytes);
        $version = self::chooseVersion($byteLen);
        if ($version === null) {
            return '';
        }

        $codewords = self::buildCodewords($bytes, $version);
        $size = 17 + 4 * $version;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFunctionPatterns($modules, $isFunction, $version, $size);
        self::drawCodewords($modules, $isFunction, $codewords, $size);

        // Chọn mask tốt nhất (0..7) theo điểm penalty chuẩn QR
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestModules = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $modules;
            self::applyMask($candidate, $isFunction, $mask, $size);
            self::drawFormatBits($candidate, $mask, $size);
            $penalty = self::computePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestModules = $candidate;
            }
        }
        unset($bestMask);

        $dim = ($size + 2 * $quietZone) * $moduleSize;
        $paths = [];
        for ($y = 0; $y < $size; $y++) {
            $x = 0;
            while ($x < $size) {
                if (!$bestModules[$y][$x]) {
                    $x++;
                    continue;
                }
                $runStart = $x;
                while ($x < $size && $bestModules[$y][$x]) {
                    $x++;
                }
                $rx = ($runStart + $quietZone) * $moduleSize;
                $ry = ($y + $quietZone) * $moduleSize;
                $rw = ($x - $runStart) * $moduleSize;
                $paths[] = '<rect x="' . $rx . '" y="' . $ry . '" width="' . $rw . '" height="' . $moduleSize . '"/>';
            }
        }

        return '<svg class="qr-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim . '" width="' . $dim . '" height="' . $dim . '" role="img" aria-label="Mã QR thông tin sách">'
            . '<rect width="' . $dim . '" height="' . $dim . '" fill="#ffffff"/>'
            . '<g fill="#0f293e">' . implode('', $paths) . '</g>'
            . '</svg>';
    }

    private static function chooseVersion(int $byteLen): ?int
    {
        foreach (self::VERSION_TABLE as $ver => $info) {
            $countBits = $ver <= 9 ? 8 : 16;
            $capacityBits = $info[0] * 8;
            $neededBits = 4 + $countBits + $byteLen * 8;
            if ($neededBits <= $capacityBits) {
                return $ver;
            }
        }
        return null;
    }

    /**
     * @param array<int, int> $bytes
     * @return array<int, int>
     */
    private static function buildCodewords(array $bytes, int $version): array
    {
        [$totalDataCW, $ecPerBlock, $g1Blocks, $g1DataCW, $g2Blocks, $g2DataCW] = self::VERSION_TABLE[$version];

        $bits = [];
        self::appendBits($bits, 0b0100, 4); // Byte mode
        self::appendBits($bits, count($bytes), $version <= 9 ? 8 : 16);
        foreach ($bytes as $b) {
            self::appendBits($bits, $b, 8);
        }

        $capacityBits = $totalDataCW * 8;
        $terminator = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminator);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCW = [];
        $bitCount = count($bits);
        for ($i = 0; $i < $bitCount; $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataCW[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCW) < $totalDataCW) {
            $dataCW[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Chia block và tính mã sửa lỗi Reed-Solomon
        $blocks = [];
        $ecBlocks = [];
        $offset = 0;
        $gen = self::rsGenerator($ecPerBlock);

        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($dataCW, $offset, $g1DataCW);
            $offset += $g1DataCW;
            $blocks[] = $block;
            $ecBlocks[] = self::rsRemainder($block, $gen);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($dataCW, $offset, $g2DataCW);
            $offset += $g2DataCW;
            $blocks[] = $block;
            $ecBlocks[] = self::rsRemainder($block, $gen);
        }

        // Trộn xen kẽ (interleave) data codewords rồi đến EC codewords
        $result = [];
        $maxDataLen = max($g1DataCW, $g2DataCW);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($blocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ec) {
                $result[] = $ec[$i];
            }
        }

        return $result;
    }

    /** @param array<int, int> $bits */
    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /** @return array<int, int> */
    private static function rsGenerator(int $degree): array
    {
        $poly = array_fill(0, $degree, 0);
        $poly[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $poly[$j] = self::gfMul($poly[$j], $root);
                if ($j + 1 < $degree) {
                    $poly[$j] ^= $poly[$j + 1];
                }
            }
            $root = self::gfMul($root, 0x02);
        }
        return $poly;
    }

    /**
     * @param array<int, int> $data
     * @param array<int, int> $gen
     * @return array<int, int>
     */
    private static function rsRemainder(array $data, array $gen): array
    {
        $deg = count($gen);
        $rem = array_fill(0, $deg, 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($rem);
            $rem[] = 0;
            for ($i = 0; $i < $deg; $i++) {
                $rem[$i] ^= self::gfMul($gen[$i], $factor);
            }
        }
        return $rem;
    }

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, bool $isDark): void
    {
        $modules[$y][$x] = $isDark;
        $isFunction[$y][$x] = true;
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawFunctionPatterns(array &$modules, array &$isFunction, int $version, int $size): void
    {
        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            self::setFunctionModule($modules, $isFunction, 6, $i, $i % 2 === 0);
            self::setFunctionModule($modules, $isFunction, $i, 6, $i % 2 === 0);
        }

        // Finder patterns + separators
        self::drawFinderPattern($modules, $isFunction, 3, 3, $size);
        self::drawFinderPattern($modules, $isFunction, $size - 4, 3, $size);
        self::drawFinderPattern($modules, $isFunction, 3, $size - 4, $size);

        // Alignment patterns
        $pos = self::ALIGNMENT_POS[$version];
        $numPos = count($pos);
        for ($i = 0; $i < $numPos; $i++) {
            for ($j = 0; $j < $numPos; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $numPos - 1) || ($i === $numPos - 1 && $j === 0)) {
                    continue;
                }
                self::drawAlignmentPattern($modules, $isFunction, $pos[$i], $pos[$j]);
            }
        }

        // Format info placeholders (sẽ ghi đè sau khi chọn mask)
        for ($i = 0; $i <= 5; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $i, false);
            self::setFunctionModule($modules, $isFunction, $i, 8, false);
        }
        self::setFunctionModule($modules, $isFunction, 8, 7, false);
        self::setFunctionModule($modules, $isFunction, 8, 8, false);
        self::setFunctionModule($modules, $isFunction, 7, 8, false);
        for ($i = 0; $i < 8; $i++) {
            self::setFunctionModule($modules, $isFunction, $size - 1 - $i, 8, false);
        }
        for ($i = 0; $i < 7; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $size - 7 + $i, false);
        }
        // Dark module cố định
        self::setFunctionModule($modules, $isFunction, 8, $size - 8, true);

        // Version info (cho version >= 7)
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) !== 0;
                $a = $size - 11 + ($i % 3);
                $b = intdiv($i, 3);
                self::setFunctionModule($modules, $isFunction, $a, $b, $bit);
                self::setFunctionModule($modules, $isFunction, $b, $a, $bit);
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawFinderPattern(array &$modules, array &$isFunction, int $cx, int $cy, int $size): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx), abs($dy));
                $isDark = ($dist !== 2 && $dist !== 4);
                self::setFunctionModule($modules, $isFunction, $x, $y, $isDark);
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function drawAlignmentPattern(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                self::setFunctionModule($modules, $isFunction, $cx + $dx, $cy + $dy, $dist !== 1);
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     * @param array<int, int> $codewords
     */
    private static function drawCodewords(array &$modules, array $isFunction, array $codewords, int $size): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? ($size - 1 - $vert) : $vert;
                    if (!$isFunction[$y][$x] && $bitIdx < $totalBits) {
                        $modules[$y][$x] = (($codewords[$bitIdx >> 3] >> (7 - ($bitIdx & 7))) & 1) !== 0;
                        $bitIdx++;
                    }
                }
            }
        }
    }

    /**
     * @param array<int, array<int, bool>> $modules
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function applyMask(array &$modules, array $isFunction, int $mask, int $size): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => (($x * $y) % 2) + (($x * $y) % 3) === 0,
                    6 => ((($x * $y) % 2) + (($x * $y) % 3)) % 2 === 0,
                    7 => ((($x + $y) % 2) + (($x * $y) % 3)) % 2 === 0,
                    default => false,
                };
                if ($invert) {
                    $modules[$y][$x] = !$modules[$y][$x];
                }
            }
        }
    }

    /** @param array<int, array<int, bool>> $modules */
    private static function drawFormatBits(array &$modules, int $mask, int $size): void
    {
        // ECC Level L = 01
        $data = (0b01 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // Bản sao 1 (quanh finder trên-trái)
        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = (($bits >> $i) & 1) !== 0;
        }
        $modules[7][8] = (($bits >> 6) & 1) !== 0;
        $modules[8][8] = (($bits >> 7) & 1) !== 0;
        $modules[8][7] = (($bits >> 8) & 1) !== 0;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = (($bits >> $i) & 1) !== 0;
        }

        // Bản sao 2 (trên-phải và dưới-trái)
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = (($bits >> $i) & 1) !== 0;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = (($bits >> $i) & 1) !== 0;
        }
    }

    /** @param array<int, array<int, bool>> $modules */
    private static function computePenalty(array $modules, int $size): int
    {
        $penalty = 0;

        // Rule 1: các ô cùng màu liên tiếp >= 5 theo hàng & cột
        for ($y = 0; $y < $size; $y++) {
            $runColor = $modules[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }
        for ($x = 0; $x < $size; $x++) {
            $runColor = $modules[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        // Rule 2: khối 2x2 cùng màu
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $modules[$y][$x];
                if ($c === $modules[$y][$x + 1] && $c === $modules[$y + 1][$x] && $c === $modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }
}
