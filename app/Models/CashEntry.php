<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashEntry extends Model
{
    public const TYPES = ['in' => 'Kamu menerima', 'out' => 'Kamu membayar'];

    protected $fillable = [
        'type', 'occurred_at', 'amount', 'ppn', 'tax', 'total', 'note', 'proof', 'user_id', 'sale_id', 'purchase_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'ppn' => 'boolean'];
    }

    /**
     * Entries created by a sale or purchase follow that document, so their amounts are not edited here.
     */
    public function isAutomatic(): bool
    {
        return $this->sale_id !== null || $this->purchase_id !== null;
    }
}
