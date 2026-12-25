<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\Exporter;
use App\Services\SaleService;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->filtered($request);

        return view('sales.index', [
            'total' => (int) (clone $query)->sum('total'),
            'sales' => $query->withCount('items')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Sale $sale): View
    {
        return view('sales.show', ['sale' => $sale->load('items'), 'settings' => Setting::values(), 'fromPos' => false]);
    }

    public function destroy(Sale $sale, SaleService $sales): RedirectResponse
    {
        $sales->void($sale);
        EventLog::record('warning', 'delete', "Transaksi {$sale->number} dihapus, stok dikembalikan");

        return redirect()->route('sales.index')->with('success', __('Transaksi dihapus dan stok dikembalikan.'));
    }

    public function export(Request $request, Exporter $exporter): Response
    {
        $rows = $this->filtered($request)->latest('id')->get()->map(fn (Sale $sale): array => [
            $sale->number, $sale->created_at->format('Y-m-d H:i'), $sale->cashier_name, __(Sale::METHODS[$sale->payment_method]),
            $sale->subtotal, $sale->discount, $sale->tax, $sale->total,
        ]);

        return $exporter->download(
            $request->input('format') === 'pdf' ? 'pdf' : 'xlsx',
            __('Riwayat transaksi'),
            [__('No. struk'), __('Tanggal'), __('Kasir'), __('Pembayaran'), __('Subtotal'), __('Diskon'), __('Pajak'), __('Total')],
            $rows,
        );
    }

    /**
     * @return Builder<Sale>
     */
    private function filtered(Request $request): Builder
    {
        $search = $request->string('q')->toString();

        return DateRange::fromRequest($request)->apply(Sale::query())
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('number', 'like', "%{$search}%")
                ->orWhere('cashier_name', 'like', "%{$search}%")
                ->orWhereHas('items', fn ($q) => $q->where('name', 'like', "%{$search}%"))));
    }
}
