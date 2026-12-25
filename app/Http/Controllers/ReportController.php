<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\Exporter;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $range = $this->range($request);
        $summary = $range->apply(Sale::query())
            ->selectRaw('count(*) as sales_count, coalesce(sum(subtotal), 0) as subtotal, coalesce(sum(discount), 0) as discount, coalesce(sum(tax), 0) as tax, coalesce(sum(total), 0) as total')
            ->first();
        $items = SaleItem::query()->whereHas('sale', fn ($q) => $range->apply($q));

        return view('reports.index', [
            'range' => $range,
            'summary' => $summary,
            'cost' => (int) (clone $items)->selectRaw('coalesce(sum(cost * quantity), 0) as cost')->value('cost'),
            'topProducts' => (clone $items)->selectRaw('name, sum(quantity) as quantity, sum(total) as total')
                ->groupBy('name')->orderByDesc('total')->orderBy('name')->limit(5)->get(),
            'methods' => $range->apply(Sale::query())->selectRaw('payment_method, count(*) as sales_count, sum(total) as total')
                ->groupBy('payment_method')->orderByDesc('total')->get(),
            'series' => $this->series($range),
        ]);
    }

    public function export(Request $request, Exporter $exporter): Response
    {
        $rows = $this->series($this->range($request))->map(fn (array $point): array => [$point['label'], $point['count'], $point['total']]);

        return $exporter->download(
            $request->input('format') === 'pdf' ? 'pdf' : 'xlsx',
            __('Laporan penjualan'),
            [__('Tanggal'), __('Jumlah transaksi'), __('Total penjualan')],
            $rows,
        );
    }

    private function range(Request $request): DateRange
    {
        return DateRange::fromRequest($request, CarbonImmutable::today()->subDays(29), CarbonImmutable::today());
    }

    /**
     * Sales per day, or per month when the range is longer than two months. Empty dates stay in as zero.
     *
     * @return Collection<int, array{label: string, count: int, total: int}>
     */
    private function series(DateRange $range): Collection
    {
        $monthly = $range->from->diffInDays($range->to) > 62;
        $length = $monthly ? 7 : 10;
        $sales = $range->apply(Sale::query())
            ->selectRaw("substr(created_at, 1, {$length}) as bucket, count(*) as sales_count, sum(total) as total")
            ->groupBy('bucket')->get()->keyBy('bucket');
        $points = collect();
        $cursor = $monthly ? $range->from->startOfMonth() : $range->from;

        // A long custom range is capped at 10 years of months.
        for ($i = 0; $cursor->lte($range->to) && $i < 120; $i++) {
            $row = $sales->get($cursor->format($monthly ? 'Y-m' : 'Y-m-d'));
            $points->push([
                'label' => $cursor->translatedFormat($monthly ? 'M Y' : 'j M Y'),
                'count' => (int) ($row->sales_count ?? 0),
                'total' => (int) ($row->total ?? 0),
            ]);
            $cursor = $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return $points;
    }
}
