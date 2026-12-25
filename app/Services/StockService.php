<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Change a product's stock and write the movement. Call inside a transaction with the product row locked.
     */
    public function move(Product $product, int $quantity, string $type, ?string $note = null): void
    {
        if ($quantity === 0) {
            return;
        }

        $balance = $product->stock + $quantity;

        if ($balance < 0) {
            throw ValidationException::withMessages([
                'items' => __('Stok :name tidak cukup. Tersisa :stock.', ['name' => $product->name, 'stock' => $product->stock]),
            ]);
        }

        $product->forceFill(['stock' => $balance])->save();

        StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'user_id' => Auth::id(),
            'type' => $type,
            'quantity' => $quantity,
            'balance' => $balance,
            'note' => $note,
        ]);
    }
}
