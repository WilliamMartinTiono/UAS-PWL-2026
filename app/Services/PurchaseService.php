<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /**
     * Create or replace a pending purchase.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?Purchase $purchase = null): Purchase
    {
        return DB::transaction(function () use ($data, $purchase): Purchase {
            if ($purchase) {
                $purchase = $this->lockPending($purchase);
            }

            $items = collect($data['items'])->map(fn (array $item): array => [
                'product_id' => Product::query()->where('name', $item['name'])->value('id'),
                'name' => $item['name'],
                'quantity' => (int) $item['quantity'],
                'unit' => $item['unit'],
                'price' => (int) $item['price'],
                'total' => (int) $item['quantity'] * (int) $item['price'],
            ]);
            $subtotal = (int) $items->sum('total');
            $tax = $data['ppn'] ? Rupiah::tax($subtotal, Setting::taxRate()) : 0;

            $purchase ??= new Purchase(['user_id' => Auth::id()]);
            $purchase->fill([
                'code' => $data['code'],
                'vendor_name' => $data['vendor_name'],
                'supplier_id' => Supplier::query()->where('name', $data['vendor_name'])->value('id'),
                'note' => $data['note'] ?? null,
                'ppn' => $data['ppn'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                ...(isset($data['receipt']) ? ['receipt' => $data['receipt']] : []),
            ])->save();

            $purchase->items()->delete();
            $purchase->items()->createMany($items);

            return $purchase;
        });
    }

    /**
     * Receive the goods: add stock, create products that do not exist yet, and book the payment.
     */
    public function receive(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase): void {
            $purchase = $this->lockPending($purchase);

            foreach ($purchase->items()->orderBy('product_id')->get() as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id)
                    ?? Product::query()->lockForUpdate()->where('name', $item->name)->first();

                if (! $product) {
                    $code = Product::nextCode();
                    $product = Product::create(['code' => $code, 'barcode' => $code, 'name' => $item->name, 'unit' => $item->unit]);
                }

                $item->update(['product_id' => $product->id]);
                $product->update(['buy_price' => $item->price]);
                $this->stock->move($product, $item->quantity, 'purchase', $purchase->code);
            }

            $purchase->update(['status' => 'received', 'received_at' => now()]);

            CashEntry::create([
                'type' => 'out',
                'occurred_at' => now(),
                'amount' => $purchase->subtotal,
                'ppn' => $purchase->ppn,
                'tax' => $purchase->tax,
                'total' => $purchase->total,
                'note' => __('Pembelian').' '.$purchase->code,
                'user_id' => Auth::id(),
                'purchase_id' => $purchase->id,
            ]);
        });
    }

    public function cancel(Purchase $purchase): void
    {
        DB::transaction(fn () => $this->lockPending($purchase)->update(['status' => 'cancelled']));
    }

    private function lockPending(Purchase $purchase): Purchase
    {
        $locked = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);

        if (! $locked->isPending()) {
            throw ValidationException::withMessages(['status' => __('Pembelian ini sudah diproses dan tidak bisa diubah.')]);
        }

        return $locked;
    }
}
