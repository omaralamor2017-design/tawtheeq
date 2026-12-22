<?php
declare(strict_types=1);

namespace Tawtheeq;

/**
 * Minimal QR Code generator: byte mode, error correction level M, versions 1-10.
 * Enough for any verification URL up to 213 bytes, with no dependencies.
 */
final class Qr
{
    private const ECC_PER_BLOCK = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
    private const BLOCKS = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

    /** @var array<int, array<int, bool>> */
    private array $m = [];
    /** @var array<int, array<int, bool>> modules that belong to fixed patterns */
    private array $fixed = [];
    private int $size;

    private function __construct(private int $version)
    {
        $this->size = $version * 4 + 17;
        $row = array_fill(0, $this->size, false);
        $this->m = $this->fixed = array_fill(0, $this->size, $row);
    }

    /** @return array<int, array<int, bool>> rows of modules, true = dark */
    public static function matrix(string $text): array
    {
        $len = strlen($text);
        for ($v = 1; $v <= 10; $v++) {
            $capacity = intdiv(self::rawModules($v), 8) - self::ECC_PER_BLOCK[$v] * self::BLOCKS[$v];
            $header = 4 + ($v < 10 ? 8 : 16);
            if ($header + $len * 8 <= $capacity * 8) {
                break;
            }
        }
        if ($v > 10) {
            throw new \LengthException('Text is too long for this QR generator.');
        }

        $bits = '0100' . str_pad(decbin($len), $v < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
        $data = array_map('bindec', str_split($bits, 8));
        for ($pad = 0xEC; count($data) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }

        $qr = new self($v);
        $qr->drawFixedPatterns();
        $qr->drawData(self::interleave($data, $v));
        return $qr->bestMask();
    }

    public static function svg(string $text, string $label = 'QR code'): string
    {
        $m = self::matrix($text);
        $n = count($m) + 8; // four-module quiet zone on each side
        $path = '';
        foreach ($m as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $n . ' ' . $n . '" role="img" aria-label="'
            . htmlspecialchars($label, ENT_QUOTES) . '" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h'
            . $n . 'v' . $n . 'H0z"/><path fill="#000" d="' . $path . '"/></svg>';
    }

    private static function rawModules(int $v): int
    {
        $r = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $a = intdiv($v, 7) + 2;
            $r -= (25 * $a - 10) * $a - 55;
            if ($v >= 7) {
                $r -= 36;
            }
        }
        return $r;
    }

    /** @param int[] $data @return int[] */
    private static function interleave(array $data, int $v): array
    {
        $blocks = self::BLOCKS[$v];
        $ecc = self::ECC_PER_BLOCK[$v];
        $total = intdiv(self::rawModules($v), 8);
        $short = intdiv($total, $blocks) - $ecc;
        $shortCount = $blocks - $total % $blocks;
        $divisor = self::rsDivisor($ecc);
        $dataBlocks = $eccBlocks = [];
        for ($i = 0, $k = 0; $i < $blocks; $i++) {
            $n = $short + ($i < $shortCount ? 0 : 1);
            $dataBlocks[$i] = array_slice($data, $k, $n);
            $eccBlocks[$i] = self::rsRemainder($dataBlocks[$i], $divisor);
            $k += $n;
        }
        $out = [];
        for ($i = 0; $i <= $short; $i++) {
            foreach ($dataBlocks as $b) {
                if (isset($b[$i])) {
                    $out[] = $b[$i];
                }
            }
        }
        for ($i = 0; $i < $ecc; $i++) {
            foreach ($eccBlocks as $b) {
                $out[] = $b[$i];
            }
        }
        return $out;
    }

    private static function gfMul(int $a, int $b): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($b >> $i) & 1) * $a;
        }
        return $z & 0xFF;
    }

    /** @return int[] */
    private static function rsDivisor(int $degree): array
    {
        $r = array_fill(0, $degree, 0);
        $r[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $r[$j] = self::gfMul($r[$j], $root) ^ ($r[$j + 1] ?? 0);
            }
            $root = self::gfMul($root, 2);
        }
        return $r;
    }

    /** @param int[] $data @param int[] $divisor @return int[] */
    private static function rsRemainder(array $data, array $divisor): array
    {
        $r = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($r);
            $r[] = 0;
            foreach ($divisor as $i => $d) {
                $r[$i] ^= self::gfMul($d, $factor);
            }
        }
        return $r;
    }

    private function set(int $x, int $y, bool $dark): void
    {
        $this->m[$y][$x] = $dark;
        $this->fixed[$y][$x] = true;
    }

    private function drawFixedPatterns(): void
    {
        $n = $this->size;
        for ($i = 0; $i < $n; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    [$x, $y] = [$cx + $dx, $cy + $dy];
                    if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) {
                        $d = max(abs($dx), abs($dy));
                        $this->set($x, $y, $d !== 2 && $d !== 4);
                    }
                }
            }
        }
        $pos = [];
        if ($this->version > 1) {
            $count = intdiv($this->version, 7) + 2;
            $step = $count === 2 ? $n - 13 : intdiv($this->version * 4 + $count * 2 + 1, $count * 2 - 2) * 2;
            for ($i = 0, $p = $n - 7; $i < $count - 1; $i++, $p -= $step) {
                array_unshift($pos, $p);
            }
            array_unshift($pos, 6);
        }
        $last = count($pos) - 1;
        foreach ($pos as $i => $cx) {
            foreach ($pos as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->drawFormat(0);
        if ($this->version >= 7) {
            $rem = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = $this->version << 12 | $rem;
            for ($i = 0; $i < 18; $i++) {
                $a = $n - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, (bool) (($bits >> $i) & 1));
                $this->set($b, $a, (bool) (($bits >> $i) & 1));
            }
        }
    }

    private function drawFormat(int $mask): void
    {
        $n = $this->size;
        $rem = $mask; // level M has format bits 00
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = ($mask << 10 | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (bool) (($bits >> $i) & 1);
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($n - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $n - 15 + $i, $bit($i));
        }
        $this->set(8, $n - 8, true);
    }

    /** @param int[] $codewords */
    private function drawData(array $codewords): void
    {
        $n = $this->size;
        $i = 0;
        $total = count($codewords) * 8;
        for ($right = $n - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $n; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $y = (($right + 1) & 2) === 0 ? $n - 1 - $vert : $vert;
                    if (!$this->fixed[$y][$x] && $i < $total) {
                        $this->m[$y][$x] = (bool) (($codewords[$i >> 3] >> (7 - ($i & 7))) & 1);
                        $i++;
                    }
                }
            }
        }
    }

    /** @return array<int, array<int, bool>> */
    private function bestMask(): array
    {
        $base = $this->m;
        $best = [];
        $lowest = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->m = $base;
            for ($y = 0; $y < $this->size; $y++) {
                for ($x = 0; $x < $this->size; $x++) {
                    if ($this->fixed[$y][$x]) {
                        continue;
                    }
                    $flip = match ($mask) {
                        0 => ($x + $y) % 2 === 0,
                        1 => $y % 2 === 0,
                        2 => $x % 3 === 0,
                        3 => ($x + $y) % 3 === 0,
                        4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                        5 => $x * $y % 2 + $x * $y % 3 === 0,
                        6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                        7 => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                    };
                    $this->m[$y][$x] = $this->m[$y][$x] !== $flip;
                }
            }
            $this->drawFormat($mask);
            $score = $this->penalty();
            if ($score < $lowest) {
                $lowest = $score;
                $best = $this->m;
            }
        }
        return $best;
    }

    private function penalty(): int
    {
        $n = $this->size;
        $lines = [];
        for ($i = 0; $i < $n; $i++) {
            $lines[] = implode('', array_map(static fn (bool $b): string => $b ? '1' : '0', $this->m[$i]));
            $lines[] = implode('', array_map(static fn (array $r): string => $r[$i] ? '1' : '0', $this->m));
        }
        $score = 0;
        foreach ($lines as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $score += strlen($run) - 2;
            }
            $score += 40 * preg_match_all('/(?=00001011101|10111010000)/', $line);
        }
        $dark = 0;
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $c = $this->m[$y][$x];
                $dark += (int) $c;
                if ($x + 1 < $n && $y + 1 < $n && $c === $this->m[$y][$x + 1]
                    && $c === $this->m[$y + 1][$x] && $c === $this->m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }
        return $score + 10 * (int) floor(abs($dark * 20 - $n * $n * 10) / ($n * $n));
    }
}
