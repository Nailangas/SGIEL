<?php
declare(strict_types=1);

/**
 * Generador QR ISO/IEC 18004 autónomo (modo Byte, ECC-L, versiones 1-5).
 * Sin dependencias externas ni CDNs; pensado para SVG en pantalla y tabla HTML en correos.
 */
final class QrCode
{
    private const VERSIONS = [
        1 => ['size' => 21, 'data' => 19,  'ecc' => 7,  'align' => []],
        2 => ['size' => 25, 'data' => 34,  'ecc' => 10, 'align' => [6, 18]],
        3 => ['size' => 29, 'data' => 55,  'ecc' => 15, 'align' => [6, 22]],
        4 => ['size' => 33, 'data' => 80,  'ecc' => 20, 'align' => [6, 26]],
        5 => ['size' => 37, 'data' => 108, 'ecc' => 26, 'align' => [6, 30]],
    ];

    /** @return list<list<bool>> */
    public static function matrix(string $data): array
    {
        $bytes = array_values(unpack('C*', $data) ?: []);
        $len = count($bytes);
        $version = null;
        foreach (self::VERSIONS as $v => $spec) {
            if ($len + 2 <= $spec['data']) {
                $version = $v;
                break;
            }
        }
        if ($version === null) {
            throw new InvalidArgumentException('QR payload exceeds supported length (106 bytes).');
        }

        $spec = self::VERSIONS[$version];
        $codewords = self::encodeDataCodewords($bytes, $spec['data']);
        $ecc = self::reedSolomon($codewords, $spec['ecc']);
        $all = array_merge($codewords, $ecc);

        $n = $spec['size'];
        $grid = array_fill(0, $n, array_fill(0, $n, null));
        $reserved = array_fill(0, $n, array_fill(0, $n, false));

        self::placeFinder($grid, $reserved, 0, 0);
        self::placeFinder($grid, $reserved, $n - 7, 0);
        self::placeFinder($grid, $reserved, 0, $n - 7);
        self::placeTiming($grid, $reserved, $n);
        self::placeAlignments($grid, $reserved, $spec['align']);
        // Dark module + reserve format info
        $grid[8][4 * $version + 9] = true;
        $reserved[8][4 * $version + 9] = true;
        self::reserveFormat($reserved, $n);
        self::placeBits($grid, $reserved, $n, $all);

        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestGrid = $grid;
        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($grid, $reserved, $n, $mask);
            self::writeFormat($candidate, $n, $mask);
            $score = self::penalty($candidate, $n);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestGrid = $candidate;
            }
        }
        unset($bestMask);
        return $bestGrid;
    }

    public static function toSvg(string $data, int $size = 180): string
    {
        $m = self::matrix($data);
        $n = count($m);
        $quiet = 2;
        $vb = $n + $quiet * 2;
        $paths = [];
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($m[$y][$x]) {
                    $px = $x + $quiet;
                    $py = $y + $quiet;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }
        $d = implode('', $paths);
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vb . ' ' . $vb . '" width="' . $size . '" height="' . $size . '" shape-rendering="crispEdges" role="img" aria-label="Código QR temporal de fichaje">'
            . '<rect width="' . $vb . '" height="' . $vb . '" fill="#ffffff"/>'
            . '<path d="' . $d . '" fill="#111827"/>'
            . '</svg>';
    }

    public static function toEmailTableHtml(string $data, int $cellPx = 5): string
    {
        $m = self::matrix($data);
        $n = count($m);
        $rows = '';
        for ($y = 0; $y < $n; $y++) {
            $cells = '';
            for ($x = 0; $x < $n; $x++) {
                $bg = $m[$y][$x] ? '#111827' : '#FFFFFF';
                $cells .= '<td style="width:' . $cellPx . 'px;height:' . $cellPx . 'px;padding:0;margin:0;background-color:' . $bg . ';font-size:1px;line-height:1px;">&nbsp;</td>';
            }
            $rows .= '<tr>' . $cells . '</tr>';
        }
        return '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto;border:8px solid #FFFFFF;background-color:#FFFFFF;border-collapse:collapse;">'
            . $rows . '</table>';
    }

    /** @param list<int> $bytes @return list<int> */
    private static function encodeDataCodewords(array $bytes, int $capacity): array
    {
        $bits = [];
        $push = static function (int $val, int $len) use (&$bits): void {
            for ($i = $len - 1; $i >= 0; $i--) {
                $bits[] = ($val >> $i) & 1;
            }
        };
        // Mode: Byte (0100), Length: 8 bits (valid for versions 1-9)
        $push(0b0100, 4);
        $push(count($bytes), 8);
        foreach ($bytes as $b) {
            $push($b, 8);
        }
        $maxBits = $capacity * 8;
        $term = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $term; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $out = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $v = 0;
            for ($j = 0; $j < 8; $j++) {
                $v = ($v << 1) | $bits[$i + $j];
            }
            $out[] = $v;
        }
        $pad = [0xEC, 0x11];
        $p = 0;
        while (count($out) < $capacity) {
            $out[] = $pad[$p % 2];
            $p++;
        }
        return $out;
    }

    /** @param list<int> $data @return list<int> */
    private static function reedSolomon(array $data, int $degree): array
    {
        $gen = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = self::gfPow($i);
            foreach ($gen as $j => $c) {
                $next[$j] ^= $c;
                $next[$j + 1] ^= self::gfMul($c, $factor);
            }
            $gen = $next;
        }
        $rem = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $rem[0];
            array_shift($rem);
            $rem[] = 0;
            for ($j = 0; $j < $degree; $j++) {
                $rem[$j] ^= self::gfMul($gen[$j + 1], $factor);
            }
        }
        return $rem;
    }

    private static function gfPow(int $exp): int
    {
        $v = 1;
        for ($i = 0; $i < $exp; $i++) {
            $v <<= 1;
            if ($v & 0x100) {
                $v ^= 0x11D;
            }
        }
        return $v;
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        while ($b > 0) {
            if ($b & 1) {
                $res ^= $a;
            }
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11D;
            }
            $b >>= 1;
        }
        return $res;
    }

    private static function placeFinder(array &$grid, array &$reserved, int $ox, int $oy): void
    {
        $n = count($grid);
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $ox + $dx;
                $y = $oy + $dy;
                if ($x < 0 || $y < 0 || $x >= $n || $y >= $n) {
                    continue;
                }
                $dark = ($dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6)
                    && ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                $grid[$x][$y] = $dark;
                $reserved[$x][$y] = true;
            }
        }
    }

    private static function placeTiming(array &$grid, array &$reserved, int $n): void
    {
        for ($i = 8; $i < $n - 8; $i++) {
            $dark = ($i % 2 === 0);
            if (!$reserved[$i][6]) {
                $grid[$i][6] = $dark;
                $reserved[$i][6] = true;
            }
            if (!$reserved[6][$i]) {
                $grid[6][$i] = $dark;
                $reserved[6][$i] = true;
            }
        }
    }

    /** @param list<int> $positions */
    private static function placeAlignments(array &$grid, array &$reserved, array $positions): void
    {
        foreach ($positions as $cx) {
            foreach ($positions as $cy) {
                if ($reserved[$cx][$cy]) {
                    continue;
                }
                for ($dx = -2; $dx <= 2; $dx++) {
                    for ($dy = -2; $dy <= 2; $dy++) {
                        $dark = (max(abs($dx), abs($dy)) !== 1);
                        $grid[$cx + $dx][$cy + $dy] = $dark;
                        $reserved[$cx + $dx][$cy + $dy] = true;
                    }
                }
            }
        }
    }

    private static function reserveFormat(array &$reserved, int $n): void
    {
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $n - 8; $i < $n; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
    }

    /** @param list<int> $bytes */
    private static function placeBits(array &$grid, array $reserved, int $n, array $bytes): void
    {
        $bitIdx = 0;
        $totalBits = count($bytes) * 8;
        $up = true;
        for ($right = $n - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $n; $step++) {
                $y = $up ? ($n - 1 - $step) : $step;
                for ($col = 0; $col < 2; $col++) {
                    $x = $right - $col;
                    if ($reserved[$x][$y]) {
                        continue;
                    }
                    $dark = false;
                    if ($bitIdx < $totalBits) {
                        $dark = (($bytes[$bitIdx >> 3] >> (7 - ($bitIdx & 7))) & 1) === 1;
                        $bitIdx++;
                    }
                    $grid[$x][$y] = $dark;
                }
            }
            $up = !$up;
        }
    }

    private static function applyMask(array $grid, array $reserved, int $n, int $mask): array
    {
        $out = [];
        for ($y = 0; $y < $n; $y++) {
            $row = [];
            for ($x = 0; $x < $n; $x++) {
                $val = (bool)$grid[$x][$y];
                if (!$reserved[$x][$y]) {
                    $inv = match ($mask) {
                        0 => (($x + $y) % 2) === 0,
                        1 => ($y % 2) === 0,
                        2 => ($x % 3) === 0,
                        3 => (($x + $y) % 3) === 0,
                        4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                        5 => (($x * $y) % 2 + ($x * $y) % 3) === 0,
                        6 => ((($x * $y) % 2 + ($x * $y) % 3) % 2) === 0,
                        default => ((($x + $y) % 2 + ($x * $y) % 3) % 2) === 0,
                    };
                    if ($inv) {
                        $val = !$val;
                    }
                }
                $row[] = $val;
            }
            $out[] = $row;
        }
        return $out;
    }

    private static function writeFormat(array &$mat, int $n, int $mask): void
    {
        // ECC-L (01) + 3-bit mask -> 5-bit data
        $data = (0b01 << 3) | $mask;
        $rem = $data << 10;
        $poly = 0x537;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= ($poly << ($i - 10));
            }
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i < 15; $i++) {
            $dark = (($bits >> $i) & 1) === 1;
            // Around top-left finder (vertical then horizontal)
            if ($i < 6) {
                $mat[$i][8] = $dark;
            } elseif ($i < 8) {
                $mat[$i + 1][8] = $dark;
            } else {
                $mat[$n - 15 + $i][8] = $dark;
            }
            if ($i < 8) {
                $mat[8][$n - 1 - $i] = $dark;
            } elseif ($i < 9) {
                $mat[8][15 - $i] = $dark;
            } else {
                $mat[8][14 - $i] = $dark;
            }
        }
    }

    private static function penalty(array $m, int $n): int
    {
        $score = 0;
        for ($y = 0; $y < $n; $y++) {
            $run = 1;
            for ($x = 1; $x < $n; $x++) {
                if ($m[$y][$x] === $m[$y][$x - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) $score += 3 + ($run - 5);
                    $run = 1;
                }
            }
            if ($run >= 5) $score += 3 + ($run - 5);
        }
        for ($x = 0; $x < $n; $x++) {
            $run = 1;
            for ($y = 1; $y < $n; $y++) {
                if ($m[$y][$x] === $m[$y - 1][$x]) {
                    $run++;
                } else {
                    if ($run >= 5) $score += 3 + ($run - 5);
                    $run = 1;
                }
            }
            if ($run >= 5) $score += 3 + ($run - 5);
        }
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        return $score;
    }
}
