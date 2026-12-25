<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Models\CashShift;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stock) {}

    /**
     * Prices always come from the database, never from the browser.
     *
     * @param  array{items: list<array{product_id: int|string, quantity: int|string}>, discount?: int|string|null, payment_method: string, paid?: int|string|null}  $data
     */
    public function checkout(User $cashier, array $data): Sale
    {
        return DB::transaction(function () use ($cashier, $data): Sale {
            $shift = CashShift::query()->whereBelongsTo($cashier)->whereNull('closed_at')->lockForUpdate()->first();

            if (! $shift) {
                throw ValidationException::withMessages(['items' => __('Buka kasir dulu sebelum mencatat penjualan.')]);
            }

            $quantities = collect($data['items'])
                ->groupBy('product_id')
                ->map(fn ($rows): int => (int) $rows->sum('quantity'));

            $products = Product::query()->whereKey($quantities->keys())->orderBy('id')->lockForUpdate()->get();
            $lines = $products->map(function (Product $product) use ($quantities): array {
                if ($product->sell_price === 0) {
                    throw ValidationException::withMessages([
                        'items' => __('Harga jual :name belum diisi.', ['name' => $product->name]),
                    ]);
                }

                $quantity = $quantities[$product->id];

                return [
                    'product_id' => $product->id,
                    'code' => $product->code,
                    'name' => $product->name,
                    'quantity' => $quantity,
                    'price' => $product->sell_price,
                    'cost' => $product->buy_price,
                    'total' => $product->sell_price * $quantity,
                ];
            });

            $subtotal = (int) $lines->sum('total');
            $discount = (int) ($data['discount'] ?? 0);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => __('Diskon tidak boleh melebihi subtotal.')]);
            }

            $rate = Setting::read('pos_tax_enabled') === '1' ? Setting::taxRate() : 0.0;
            $tax = Rupiah::tax($subtotal - $discount, $rate);
            $total = $subtotal - $discount + $tax;
            $paid = $data['payment_method'] === 'cash' ? (int) ($data['paid'] ?? 0) : $total;

            if ($paid < $total) {
                throw ValidationException::withMessages(['paid' => __('Uang yang dibayar kurang dari total.')]);
            }

            $sale = Sale::create([
                'number' => (string) Str::uuid(),
                'user_id' => $cashier->id,
                'cashier_name' => $cashier->name,
                'cash_shift_id' => $shift->id,
                'payment_method' => $data['payment_method'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_rate' => $rate,
                'tax' => $tax,
                'total' => $total,
                'paid' => $paid,
                'change' => $paid - $total,
            ]);
            $sale->update(['number' => sprintf('TRX-%s-%05d', $sale->created_at->format('Ymd'), $sale->id)]);
            $sale->items()->createMany($lines);

            foreach ($products as $product) {
                $this->stock->move($product, -$quantities[$product->id], 'sale', $sale->number);
            }

            CashEntry::create([
                'type' => 'in',
                'occurred_at' => $sale->created_at,
                'amount' => $subtotal - $discount,
                'ppn' => $tax > 0,
                'tax' => $tax,
                'total' => $total,
                'note' => __('Penjualan').' '.$sale->number,
                'user_id' => $cashier->id,
                'sale_id' => $sale->id,
            ]);

            return $sale;
        });
    }

    /**
     * Delete a sale, return its stock, and drop its accounting entry (removed by cascade).
     */
    public function void(Sale $sale): void
    {
        DB::transaction(function () use ($sale): void {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $items = $sale->items()->whereNotNull('product_id')->get()->keyBy('product_id');

            Product::query()->whereKey($items->keys())->orderBy('id')->lockForUpdate()->get()
                ->each(fn (Product $product) => $this->stock->move($product, $items[$product->id]->quantity, 'void', $sale->number));

            $sale->delete();
        });
    }
}
