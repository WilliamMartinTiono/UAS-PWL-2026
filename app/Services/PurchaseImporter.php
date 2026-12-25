<?php

namespace App\Services;

use App\Models\Purchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseImporter
{
    public const HEADINGS = ['Kode Transaksi', 'Vendor', 'Catatan', 'Nama Barang', 'Qty', 'Satuan', 'Harga Beli', 'PPN'];

    public function __construct(private Spreadsheet $spreadsheet, private PurchaseService $purchases) {}

    /**
     * Rows with the same transaction code become one pending purchase. Existing codes are skipped.
     */
    public function import(string $path): int
    {
        try {
            $rows = $this->spreadsheet->read($path);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($rows === [] || array_diff(array_map(mb_strtolower(...), self::HEADINGS), array_keys($rows[0])) !== []) {
            throw ValidationException::withMessages(['file' => __('Kolom tidak cocok. Unduh Excel pembelian dan pakai formatnya.')]);
        }

        return DB::transaction(function () use ($rows): int {
            $count = 0;

            foreach (collect($rows)->groupBy('kode transaksi') as $code => $group) {
                if (Purchase::query()->where('code', $code)->exists()) {
                    continue;
                }

                $data = [
                    'code' => (string) $code,
                    'vendor_name' => $group[0]['vendor'],
                    'note' => $group[0]['catatan'],
                    'ppn' => in_array(mb_strtolower($group[0]['ppn']), ['ya', 'yes', '1', 'aktif'], true),
                    'items' => $group->map(fn (array $row): array => [
                        'name' => $row['nama barang'], 'quantity' => $row['qty'], 'unit' => $row['satuan'] ?: 'pcs', 'price' => $row['harga beli'],
                    ])->all(),
                ];
                $validator = Validator::make($data, Purchase::rules());

                if ($validator->fails()) {
                    throw ValidationException::withMessages(['file' => "{$code}: ".$validator->errors()->first()]);
                }

                $this->purchases->save($data);
                $count++;
            }

            return $count;
        });
    }
}
