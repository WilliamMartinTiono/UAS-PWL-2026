<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPES = ['initial' => 'Stok awal', 'adjustment' => 'Penyesuaian', 'import' => 'Impor', 'purchase' => 'Pembelian', 'sale' => 'Penjualan', 'void' => 'Pembatalan'];

    public const UPDATED_AT = null;

    protected $fillable = ['product_id', 'product_name', 'user_id', 'type', 'quantity', 'balance', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
