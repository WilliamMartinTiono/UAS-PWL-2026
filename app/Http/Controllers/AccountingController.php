<?php

namespace App\Http\Controllers;

use App\Models\CashEntry;
use App\Models\EventLog;
use App\Models\Setting;
use App\Services\UploadService;
use App\Support\DateRange;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public const PERIODS = ['all' => 'Semua', 'daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'];

    public function __construct(private UploadService $uploads) {}

    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $period = array_key_exists($request->string('period')->toString(), self::PERIODS) ? $request->string('period')->toString() : 'all';
        $date = CarbonImmutable::parse($request->input('date') ?: 'today');
        $query = DateRange::forPeriod($period, $date)->apply(CashEntry::query(), 'occurred_at');
        $totals = (clone $query)->selectRaw('type, sum(total) as amount')->groupBy('type')->pluck('amount', 'type');

        return view('accounting.index', [
            'entries' => $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'received' => (int) ($totals['in'] ?? 0),
            'paid' => (int) ($totals['out'] ?? 0),
            'period' => $period,
            'date' => $date,
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->input('type') === 'out' ? 'out' : 'in';

        return view('accounting.form', ['entry' => new CashEntry(['type' => $type, 'occurred_at' => now()]), 'taxRate' => Setting::taxRate()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['proof'] = $this->uploads->store($request->file('proof'), 'accounting');
        $entry = CashEntry::create([...$data, 'user_id' => $request->user()->id]);
        EventLog::record('info', 'create', 'Akuntansi: '.CashEntry::TYPES[$entry->type].' '.Rupiah::format($entry->total));

        return $request->input('action') === 'continue'
            ? redirect()->route('accounting.create', ['type' => $entry->type])->with('success', __('Transaksi disimpan. Isi transaksi berikutnya.'))
            : redirect()->route('accounting.index')->with('success', __('Transaksi disimpan.'));
    }

    public function show(CashEntry $entry): View
    {
        return view('accounting.show', ['entry' => $entry]);
    }

    public function edit(CashEntry $entry): View
    {
        return view('accounting.form', ['entry' => $entry, 'taxRate' => Setting::taxRate()]);
    }

    public function update(Request $request, CashEntry $entry): RedirectResponse
    {
        $data = $entry->isAutomatic()
            ? $request->validate(['note' => ['nullable', 'string', 'max:2000'], 'proof' => UploadService::DOCUMENT])
            : $this->validated($request);
        $data['proof'] = $this->uploads->store($request->file('proof'), 'accounting', $entry->proof);
        $entry->update($data);
        EventLog::record('info', 'update', "Transaksi akuntansi #{$entry->id} diubah");

        return redirect()->route('accounting.show', $entry)->with('success', __('Transaksi disimpan.'));
    }

    public function destroy(CashEntry $entry): RedirectResponse
    {
        if ($entry->isAutomatic()) {
            return back()->withErrors(['entry' => __('Transaksi ini berasal dari penjualan atau pembelian, jadi tidak bisa dihapus dari sini.')]);
        }

        $entry->delete();
        $this->uploads->delete($entry->proof);
        EventLog::record('warning', 'delete', "Transaksi akuntansi #{$entry->id} dihapus");

        return redirect()->route('accounting.index')->with('success', __('Transaksi dihapus.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,out'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:2000'],
            'proof' => UploadService::DOCUMENT,
        ]);
        $ppn = $request->boolean('ppn');
        $tax = $ppn ? Rupiah::tax((int) $data['amount'], Setting::taxRate()) : 0;

        return [
            'type' => $data['type'],
            'occurred_at' => $data['date'].' '.$data['time'],
            'amount' => (int) $data['amount'],
            'ppn' => $ppn,
            'tax' => $tax,
            'total' => $data['amount'] + $tax,
            'note' => $data['note'] ?? null,
        ];
    }
}
