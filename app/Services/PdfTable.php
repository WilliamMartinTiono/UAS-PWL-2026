<?php

namespace App\Services;

/**
 * Writes a titled table as a landscape A4 PDF using the built-in Helvetica fonts.
 */
class PdfTable
{
    private const WIDTH = 842;

    private const HEIGHT = 595;

    private const MARGIN = 36;

    private const ROWS_PER_PAGE = 30;

    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public function write(string $title, string $subtitle, array $headings, iterable $rows): string
    {
        $rows = collect($rows)->map(fn (array $row): array => array_map(
            fn ($value): string => is_int($value) ? number_format($value, 0, ',', '.') : (string) $value,
            array_values($row),
        ));
        $lengths = [];

        foreach ($headings as $i => $heading) {
            $lengths[$i] = min(40, max(6, mb_strlen($heading), (int) $rows->max(fn (array $row): int => mb_strlen($row[$i] ?? ''))));
        }

        $usable = self::WIDTH - 2 * self::MARGIN;
        $widths = array_map(fn (int $length): float => $usable * $length / array_sum($lengths), $lengths);
        $pages = $rows->chunk(self::ROWS_PER_PAGE);
        $pages = $pages->isEmpty() ? collect([collect()]) : $pages;
        $streams = [];

        foreach ($pages->values() as $index => $page) {
            $y = self::HEIGHT - self::MARGIN - 12;
            $stream = $this->textAt(self::MARGIN, $y, $title, 15, true).$this->textAt(self::MARGIN, $y - 16, $subtitle, 9);
            $stream .= $this->textAt(self::WIDTH - self::MARGIN - 50, $y, ($index + 1).' / '.$pages->count(), 9);
            $y -= 42;
            $stream .= '0.90 0.93 0.95 rg '.self::MARGIN.' '.($y - 5)." {$usable} 16 re f 0 g\n";
            $stream .= $this->line($headings, $widths, $y, true);

            foreach ($page as $row) {
                $y -= 15;
                $stream .= $this->line($row, $widths, $y);
            }

            $streams[] = $stream;
        }

        return $this->document($streams);
    }

    /**
     * @param  list<string>  $cells
     * @param  list<float>  $widths
     */
    private function line(array $cells, array $widths, float $y, bool $bold = false): string
    {
        $x = self::MARGIN;
        $out = '';

        foreach ($widths as $i => $width) {
            $out .= $this->textAt($x + 3, $y, mb_strimwidth($cells[$i] ?? '', 0, max(3, (int) floor($width / 4.6)), '..'), 8, $bold);
            $x += $width;
        }

        return $out;
    }

    private function textAt(float $x, float $y, string $text, int $size, bool $bold = false): string
    {
        $text = mb_convert_encoding(preg_replace('/\s+/u', ' ', $text), 'Windows-1252', 'UTF-8');
        $text = strtr($text, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);

        return sprintf("BT /%s %d Tf %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, $text);
    }

    /**
     * @param  list<string>  $streams
     */
    private function document(array $streams): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];

        foreach ($streams as $i => $stream) {
            $page = 5 + $i * 2;
            $kids[] = "{$page} 0 R";
            $objects[$page] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::WIDTH.' '.self::HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.($page + 1).' 0 R >>';
            $objects[$page + 1] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $start = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$start}\n%%EOF";
    }
}
