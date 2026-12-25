<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Draws Code 128 barcodes and QR codes as inline SVG.
 */
class Barcode
{
    private const CODE128 = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313', '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111', '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    /** Data codewords, error correction codewords, and alignment position for versions 1 to 5, level L. */
    private const QR_VERSIONS = [1 => [19, 7, 0], [34, 10, 18], [55, 15, 22], [80, 20, 26], [108, 26, 30]];

    /**
     * Bar and space widths for Code 128 set B, starting with a bar.
     */
    public function code128(string $text): string
    {
        if ($text === '' || preg_match('/[^\x20-\x7E]/', $text)) {
            throw new InvalidArgumentException('Code 128 supports printable ASCII only.');
        }

        $values = [104];

        foreach (str_split($text) as $character) {
            $values[] = ord($character) - 32;
        }

        $checksum = 104;

        foreach (array_slice($values, 1) as $i => $value) {
            $checksum += ($i + 1) * $value;
        }

        $values[] = $checksum % 103;
        $values[] = 106;

        return implode('', array_map(fn (int $value): string => self::CODE128[$value], $values));
    }

    public function code128Svg(string $text): string
    {
        $x = 10;
        $path = '';

        foreach (str_split($this->code128($text)) as $i => $width) {
            if ($i % 2 === 0) {
                $path .= "M{$x} 0h{$width}v50h-{$width}z";
            }

            $x += (int) $width;
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.($x + 10).' 50" preserveAspectRatio="none" shape-rendering="crispEdges" role="img"><rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="'.$path.'"/></svg>';
    }

    public function qrSvg(string $text): string
    {
        $modules = $this->qr($text);
        $size = count($modules);
        $path = '';

        foreach ($modules as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M'.($x + 4).' '.($y + 4).'h1v1h-1z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.($size + 8).' '.($size + 8).'" shape-rendering="crispEdges" role="img"><rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="'.$path.'"/></svg>';
    }

    /**
     * QR code in byte mode, error correction level L, mask 0. Holds up to 106 bytes.
     *
     * @return list<list<bool>>
     */
    public function qr(string $text): array
    {
        $length = strlen($text);
        $version = collect(self::QR_VERSIONS)->search(fn (array $spec): bool => $length + 2 <= $spec[0]);

        if ($version === false) {
            throw new InvalidArgumentException('Text is too long for this QR code.');
        }

        [$dataCount, $eccCount, $alignment] = self::QR_VERSIONS[$version];
        $bits = '0100'.sprintf('%08b', $length);

        foreach (str_split($text) as $byte) {
            $bits .= sprintf('%08b', ord($byte));
        }

        $bits .= '0000';
        $codewords = array_map(bindec(...), str_split($bits, 8));

        for ($pad = 0; count($codewords) < $dataCount; $pad++) {
            $codewords[] = $pad % 2 === 0 ? 0xEC : 0x11;
        }

        $codewords = [...$codewords, ...$this->reedSolomon($codewords, $eccCount)];
        $size = 17 + 4 * $version;
        $grid = array_fill(0, $size, array_fill(0, $size, null));

        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$left, $top]) {
            for ($y = -1; $y <= 7; $y++) {
                for ($x = -1; $x <= 7; $x++) {
                    if (isset($grid[$top + $y]) && array_key_exists($left + $x, $grid[$top + $y])) {
                        $ring = max(abs($x - 3), abs($y - 3));
                        $grid[$top + $y][$left + $x] = $ring !== 2 && $ring !== 4;
                    }
                }
            }
        }

        for ($i = 8; $i < $size - 8; $i++) {
            $grid[6][$i] = $grid[$i][6] = $i % 2 === 0;
        }

        if ($alignment) {
            for ($y = -2; $y <= 2; $y++) {
                for ($x = -2; $x <= 2; $x++) {
                    $grid[$alignment + $y][$alignment + $x] = max(abs($x), abs($y)) !== 1;
                }
            }
        }

        // Format information for level L with mask 0, most significant bit first.
        $format = '111011111000100';

        for ($i = 0; $i < 15; $i++) {
            $dark = $format[$i] === '1';
            [$x, $y] = $i < 8 ? [$i < 6 ? $i : $i + 1, 8] : [8, $i === 8 ? 7 : 14 - $i];
            $grid[$y][$x] = $dark;
            [$x, $y] = $i < 7 ? [8, $size - 1 - $i] : [$size - 15 + $i, 8];
            $grid[$y][$x] = $dark;
        }

        $grid[$size - 8][8] = true;
        $stream = implode('', array_map(fn (int $codeword): string => sprintf('%08b', $codeword), $codewords));
        $position = 0;
        $upward = true;

        for ($right = $size - 1; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right--;
            }

            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? $size - 1 - $step : $step;

                foreach ([$right, $right - 1] as $x) {
                    if ($grid[$y][$x] === null) {
                        $grid[$y][$x] = (($stream[$position++] ?? '0') === '1') !== (($x + $y) % 2 === 0);
                    }
                }
            }

            $upward = ! $upward;
        }

        return $grid;
    }

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    private function reedSolomon(array $data, int $count): array
    {
        $generator = [1];

        for ($i = 0, $root = 1; $i < $count; $i++, $root = $this->multiply($root, 2)) {
            $next = array_fill(0, count($generator) + 1, 0);

            foreach ($generator as $j => $coefficient) {
                $next[$j] ^= $coefficient;
                $next[$j + 1] ^= $this->multiply($coefficient, $root);
            }

            $generator = $next;
        }

        $remainder = [...$data, ...array_fill(0, $count, 0)];

        foreach (array_keys($data) as $i) {
            $factor = $remainder[$i];

            foreach ($generator as $j => $coefficient) {
                $remainder[$i + $j] ^= $this->multiply($coefficient, $factor);
            }
        }

        return array_slice($remainder, count($data));
    }

    private function multiply(int $a, int $b): int
    {
        $product = 0;

        for (; $b > 0; $b >>= 1) {
            if ($b & 1) {
                $product ^= $a;
            }

            $a = ($a << 1) ^ ($a & 0x80 ? 0x11D : 0);
        }

        return $product;
    }
}
