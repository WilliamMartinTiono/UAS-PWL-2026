<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Reads and writes simple one-sheet .xlsx files using PHP's zip extension.
 */
class Spreadsheet
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const MAX_PART_BYTES = 30 * 1024 * 1024;

    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public function write(array $headings, iterable $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="'.self::NS.'"><cols><col min="1" max="'.count($headings).'" width="20" customWidth="1"/></cols><sheetData>';
        $xml .= $this->row($headings, 1, 1);
        $number = 1;

        foreach ($rows as $row) {
            $xml .= $this->row($row, ++$number, 0);
        }

        $xml .= '</sheetData></worksheet>';
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="'.self::NS.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="'.self::NS.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
        $contents = file_get_contents($path);
        unlink($path);

        return $contents;
    }

    /**
     * Read the first sheet as rows keyed by lower-cased heading.
     *
     * @return list<array<string, string>>
     */
    public function read(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('File Excel tidak bisa dibuka.'));
        }

        try {
            $shared = [];

            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->part($zip, 'xl/sharedStrings.xml')->si as $item) {
                    $shared[] = $this->text($item);
                }
            }

            $sheet = $this->part($zip, $this->firstSheet($zip));
        } finally {
            $zip->close();
        }

        $headings = null;
        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $cells = [];

            foreach ($row->c as $cell) {
                $column = $this->columnIndex((string) $cell['r'], count($cells));
                $cells[$column] = trim(match ((string) $cell['t']) {
                    's' => $shared[(int) $cell->v] ?? '',
                    'inlineStr' => $this->text($cell->is),
                    default => (string) $cell->v,
                });
            }

            if (implode('', $cells) === '') {
                continue;
            }

            if ($headings === null) {
                $headings = array_map(mb_strtolower(...), $cells);

                continue;
            }

            $values = [];

            foreach ($headings as $column => $heading) {
                $values[$heading] = $cells[$column] ?? '';
            }

            $rows[] = $values;
        }

        return $rows;
    }

    /**
     * @param  array<int, string|int|float|null>  $values
     */
    private function row(array $values, int $number, int $style): string
    {
        $xml = '<row r="'.$number.'">';

        foreach (array_values($values) as $index => $value) {
            $reference = $this->columnName($index).$number;

            if (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$reference.'" s="'.$style.'"><v>'.$value.'</v></c>';
            } else {
                $clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value);
                $xml .= '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string) $clean, ENT_XML1).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    private function part(ZipArchive $zip, string $name): \SimpleXMLElement
    {
        $stat = $zip->statName($name);

        if ($stat === false || $stat['size'] > self::MAX_PART_BYTES) {
            throw new RuntimeException(__('File Excel tidak bisa dibaca.'));
        }

        $xml = simplexml_load_string($zip->getFromName($name), options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        if ($xml === false) {
            throw new RuntimeException(__('File Excel tidak bisa dibaca.'));
        }

        return $xml;
    }

    private function firstSheet(ZipArchive $zip): string
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $zip->getNameIndex($i))) {
                return $zip->getNameIndex($i);
            }
        }

        throw new RuntimeException(__('File Excel tidak bisa dibaca.'));
    }

    private function text(\SimpleXMLElement $node): string
    {
        $text = (string) $node->t;

        foreach ($node->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    private function columnIndex(string $reference, int $fallback): int
    {
        if (! preg_match('/^([A-Z]+)/', $reference, $match)) {
            return $fallback;
        }

        $index = 0;

        foreach (str_split($match[1]) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }

        return $index - 1;
    }

    private function columnName(int $index): string
    {
        $name = '';

        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $name = chr(65 + ($index - 1) % 26).$name;
        }

        return $name;
    }
}
