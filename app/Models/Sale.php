<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const METHODS = ['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'debit' => 'Kartu debit'];

    protected $fillable = [
        'number', 'user_id', 'cashier_name', 'cash_shift_id', 'payment_method',
        'subtotal', 'discount', 'tax_rate', 'tax', 'total', 'paid', 'change',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
