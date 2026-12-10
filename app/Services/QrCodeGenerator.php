<?php

namespace App\Services;

/**
 * Pure-PHP ISO/IEC 18004 Byte-mode QR Code SVG generator (Versions 1..10, ECC-L).
 * Generates scannable UPI & payment-link QR codes with zero external dependencies.
 */
class QrCodeGenerator
{
    // [version => [size, totalDataBytes, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data, alignCenters, remBits]]
    private const SPECS = [
        1  => [21, 19,  7,  1, 19,  0, 0, [],           0],
        2  => [25, 34,  10, 1, 34,  0, 0, [6, 18],      7],
        3  => [29, 55,  15, 1, 55,  0, 0, [6, 22],      7],
        4  => [33, 80,  20, 1, 80,  0, 0, [6, 26],      7],
        5  => [37, 108, 26, 1, 108, 0, 0, [6, 30],      7],
        6  => [41, 136, 18, 2, 68,  0, 0, [6, 34],      7],
        7  => [45, 156, 20, 2, 78,  0, 0, [6, 22, 38],  0],
        8  => [49, 194, 24, 2, 97,  0, 0, [6, 24, 42],  0],
        9  => [53, 232, 30, 2, 116, 0, 0, [6, 26, 46],  0],
        10 => [57, 274, 18, 2, 68,  2, 69, [6, 28, 50], 0],
    ];

    public static function svg(string $data, int $pixelSize = 180, string $fg = '#0F172A', string $bg = '#FFFFFF'): string
    {
        $bytes = array_values(unpack('C*', $data) ?: []);
        $len = count($bytes);

        $version = null;
        foreach (self::SPECS as $ver => $spec) {
            $ccBits = $ver >= 10 ? 16 : 8;
            $capacityBits = $spec[1] * 8;
            if ((4 + $ccBits + ($len * 8)) <= $capacityBits) {
                $version = $ver;
                break;
            }
        }

        if ($version === null) {
            $version = 10;
            $bytes = array_slice($bytes, 0, 270);
            $len = count($bytes);
        }

        $spec = self::SPECS[$version];
        [$size, $dataBytes, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $alignCenters, $remBits] = $spec;

        // 1. Encode bit stream (Mode 0100 + count + data + terminator + pad bytes)
        $bits = [];
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, $len, $version >= 10 ? 16 : 8);
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        $targetBits = $dataBytes * 8;
        $termLen = min(4, $targetBits - count($bits));
        self::pushBits($bits, 0, $termLen);
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($bits) < $targetBits) {
            self::pushBits($bits, $padBytes[$padIdx % 2], 8);
            $padIdx++;
        }

        // Convert bits to data codewords
        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $codewords[] = $val;
        }

        // 2. Split into blocks & compute Reed-Solomon EC codewords
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Blocks; $i++) {
            $blk = array_slice($codewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $blk;
            $ecBlocks[] = self::rsCompute($blk, $ecPerBlock);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $blk = array_slice($codewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $blk;
            $ecBlocks[] = self::rsCompute($blk, $ecPerBlock);
        }

        // 3. Interleave data + EC codewords
        $streamBits = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$i])) {
                    self::pushBits($streamBits, $blk[$i], 8);
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ec) {
                if (isset($ec[$i])) {
                    self::pushBits($streamBits, $ec[$i], 8);
                }
            }
        }
        for ($i = 0; $i < $remBits; $i++) {
            $streamBits[] = 0;
        }

        // 4. Build QR matrix with function patterns
        $modules = array_fill(0, $size, array_fill(0, $size, null));
        $isFunc = array_fill(0, $size, array_fill(0, $size, false));
        self::placeFinderRC($modules, $isFunc, 0, 0);
        self::placeFinderRC($modules, $isFunc, 0, $size - 7);
        self::placeFinderRC($modules, $isFunc, $size - 7, 0);
        self::placeSeparatorsRC($modules, $isFunc, $size);
        self::placeAlignmentRC($modules, $isFunc, $alignCenters, $size);
        self::placeTimingRC($modules, $isFunc, $size);
        $modules[$size - 8][8] = true;
        $isFunc[$size - 8][8] = true;
        self::reserveFormatArea($modules, $isFunc, $size);
        if ($version >= 7) {
            self::drawVersionInfo($modules, $isFunc, $version, $size);
        }

        // 5. Place data bits in zig-zag order
        $bitIdx = 0;
        $totalStream = count($streamBits);
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $stripIndex = ($right < 6) ? intdiv($size - 2 - $right, 2) : intdiv($size - 1 - $right, 2);
                $row = ($stripIndex % 2 === 0) ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $col = $right - $j;
                    if (! $isFunc[$row][$col]) {
                        $modules[$row][$col] = ($bitIdx < $totalStream) ? ($streamBits[$bitIdx] === 1) : false;
                        $bitIdx++;
                    }
                }
            }
        }

        // 6. Try all 8 masks & pick lowest penalty
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($modules, $isFunc, $size, $mask);
            self::drawFormatInfo($candidate, $size, $mask);
            $penalty = self::penaltyScore($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
            }
        }

        $final = self::applyMask($modules, $isFunc, $size, $bestMask);
        self::drawFormatInfo($final, $size, $bestMask);

        // 7. Render compact crisp SVG with 3-module quiet zone
        $quiet = 3;
        $viewSize = $size + ($quiet * 2);
        $rects = [];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($final[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $rects[] = "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\"/>";
                }
            }
        }

        $pathRects = implode('', $rects);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$viewSize.' '.$viewSize.'" width="'.$pixelSize.'" height="'.$pixelSize.'" shape-rendering="crispEdges" role="img" aria-label="UPI QR Code">'
            .'<rect width="100%" height="100%" fill="'.$bg.'"/>'
            .'<g fill="'.$fg.'">'.$pathRects.'</g>'
            .'</svg>';
    }

    private static function pushBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hi = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $res;
    }

    private static function rsCompute(array $data, int $ecLen): array
    {
        // Build generator polynomial
        $gen = [1];
        $root = 1;
        for ($i = 0; $i < $ecLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= self::gfMul($gen[$j], $root);
            }
            $gen = $next;
            $root = self::gfMul($root, 2);
        }

        $rem = array_fill(0, $ecLen, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $rem[0];
            array_shift($rem);
            $rem[] = 0;
            for ($j = 0; $j < $ecLen; $j++) {
                $rem[$j] ^= self::gfMul($gen[$j + 1], $factor);
            }
        }

        return $rem;
    }

    private static function placeFinderRC(array &$m, array &$f, int $top, int $left): void
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $dark = ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                $m[$top + $r][$left + $c] = $dark;
                $f[$top + $r][$left + $c] = true;
            }
        }
    }

    private static function placeSeparatorsRC(array &$m, array &$f, int $size): void
    {
        for ($i = 0; $i < 8; $i++) {
            // Top-left
            $m[7][$i] = false; $f[7][$i] = true;
            $m[$i][7] = false; $f[$i][7] = true;
            // Top-right
            $m[7][$size - 8 + $i] = false; $f[7][$size - 8 + $i] = true;
            $m[$i][$size - 8] = false; $f[$i][$size - 8] = true;
            // Bottom-left
            $m[$size - 8][$i] = false; $f[$size - 8][$i] = true;
            $m[$size - 8 + $i][7] = false; $f[$size - 8 + $i][7] = true;
        }
    }

    private static function placeAlignmentRC(array &$m, array &$f, array $centers, int $size): void
    {
        foreach ($centers as $rCenter) {
            foreach ($centers as $cCenter) {
                if (($rCenter <= 8 && $cCenter <= 8)
                    || ($rCenter <= 8 && $cCenter >= $size - 9)
                    || ($rCenter >= $size - 9 && $cCenter <= 8)) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dark = max(abs($dr), abs($dc)) !== 1;
                        $m[$rCenter + $dr][$cCenter + $dc] = $dark;
                        $f[$rCenter + $dr][$cCenter + $dc] = true;
                    }
                }
            }
        }
    }

    private static function placeTimingRC(array &$m, array &$f, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2 === 0);
            if (! $f[6][$i]) {
                $m[6][$i] = $dark;
                $f[6][$i] = true;
            }
            if (! $f[$i][6]) {
                $m[$i][6] = $dark;
                $f[$i][6] = true;
            }
        }
    }

    private static function reserveFormatArea(array &$m, array &$f, int $size): void
    {
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $f[8][$i] = true;
                $f[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $f[8][$size - 1 - $i] = true;
            if ($i < 7) {
                $f[$size - 1 - $i][8] = true;
            }
        }
    }

    private static function drawVersionInfo(array &$m, array &$f, int $version, int $size): void
    {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;

        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $a = intdiv($i, 3);
            $b = $size - 11 + ($i % 3);
            $m[$a][$b] = $bit; $f[$a][$b] = true;
            $m[$b][$a] = $bit; $f[$b][$a] = true;
        }
    }

    private static function drawFormatInfo(array &$m, int $size, int $mask): void
    {
        // ECC-L = 01 (bits: 01xxx)
        $data = (0b01 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // First copy around top-left finder (bit 0 at (8,0) or MSB? ISO 18004: bit 14 is at (8,0), bit 0 is at (0,8))
        for ($i = 0; $i <= 5; $i++) {
            $m[8][$i] = (($bits >> (14 - $i)) & 1) === 1;
        }
        $m[8][7] = (($bits >> 8) & 1) === 1;
        $m[8][8] = (($bits >> 7) & 1) === 1;
        $m[7][8] = (($bits >> 6) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $m[5 - $i][8] = (($bits >> (5 - $i)) & 1) === 1;
        }

        // Second copy (bit 14 bottom-left (size-1,8)..(size-7,8), bit 7..0 right of top-right (8, size-8)..(8, size-1))
        for ($i = 0; $i <= 6; $i++) {
            $m[$size - 1 - $i][8] = (($bits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 0; $i <= 7; $i++) {
            $m[8][$size - 8 + $i] = (($bits >> (7 - $i)) & 1) === 1;
        }
    }

    private static function applyMask(array $m, array $f, int $size, int $mask): array
    {
        $out = $m;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($f[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($r + $c) % 2 === 0,
                    1 => $r % 2 === 0,
                    2 => $c % 3 === 0,
                    3 => ($r + $c) % 3 === 0,
                    4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
                    5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $out[$r][$c] = ! $out[$r][$c];
                }
            }
        }

        return $out;
    }

    private static function penaltyScore(array $m, int $size): int
    {
        $score = 0;
        // N1: 5+ same colored modules in row or col
        for ($r = 0; $r < $size; $r++) {
            $runH = 1;
            $runV = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($m[$r][$c] === $m[$r][$c - 1]) {
                    $runH++;
                    if ($runH === 5) {
                        $score += 3;
                    } elseif ($runH > 5) {
                        $score += 1;
                    }
                } else {
                    $runH = 1;
                }
                if ($m[$c][$r] === $m[$c - 1][$r]) {
                    $runV++;
                    if ($runV === 5) {
                        $score += 3;
                    } elseif ($runV > 5) {
                        $score += 1;
                    }
                } else {
                    $runV = 1;
                }
            }
        }
        // N2: 2x2 blocks
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $m[$r][$c];
                if ($v === $m[$r][$c + 1] && $v === $m[$r + 1][$c] && $v === $m[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }

        return $score;
    }
}
