<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $seesSales = $user->canAccess('sales') || $user->canAccess('pos') || $user->canAccess('reports');
        $seesStock = $user->canAccess('products');
        $week = $seesSales ? $this->lastSevenDays() : null;

        return view('dashboard', [
            'salesTotal' => $week?->last()['total'],
            'salesCount' => $week?->last()['count'],
            'week' => $week,
            'lowStock' => $seesStock ? Product::query()->lowStock()->orderBy('stock')->limit(8)->get() : null,
            'expiring' => $seesStock ? Product::query()->expiring()->orderBy('expires_at')->limit(8)->get() : null,
            'logs' => $user->canAccess('logs') ? EventLog::query()->latest('id')->limit(8)->get() : null,
        ]);
    }

    /**
     * Sales per day for the last seven days, today last. Days without sales stay in as zero.
     *
     * @return Collection<int, array{label: string, short: string, count: int, total: int}>
     */
    private function lastSevenDays(): Collection
    {
        $sales = Sale::query()->where('created_at', '>=', today()->subDays(6))
            ->selectRaw('substr(created_at, 1, 10) as day, count(*) as sales_count, sum(total) as total')
            ->groupBy('day')->get()->keyBy('day');

        return collect(range(6, 0))->map(function (int $daysAgo) use ($sales): array {
            $date = today()->subDays($daysAgo);
            $row = $sales->get($date->format('Y-m-d'));

            return [
                'label' => $date->translatedFormat('l, j F'),
                'short' => $date->translatedFormat('D'),
                'count' => (int) ($row->sales_count ?? 0),
                'total' => (int) ($row->total ?? 0),
            ];
        });
    }
}
