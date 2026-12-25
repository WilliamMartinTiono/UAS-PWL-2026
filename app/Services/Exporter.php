<?php

namespace App\Services;

use App\Models\EventLog;
use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class Exporter
{
    public function __construct(private Spreadsheet $spreadsheet, private PdfTable $pdf) {}

    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public function download(string $format, string $title, array $headings, iterable $rows): Response
    {
        [$body, $type, $extension] = $format === 'pdf'
            ? [$this->pdf->write($title, Setting::read('company_name').' - '.now()->format('d/m/Y H:i'), $headings, $rows), 'application/pdf', 'pdf']
            : [$this->spreadsheet->write($headings, $rows), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xlsx'];

        EventLog::record('debug', 'export', "Unduh {$title} (.{$extension})");

        return response($body, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="'.Str::slug($title).'-'.now()->format('Ymd-His').'.'.$extension.'"',
        ]);
    }
}
