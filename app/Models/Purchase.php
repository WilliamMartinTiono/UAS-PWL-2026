<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    public const STATUSES = ['pending' => 'Pending', 'received' => 'Diterima', 'cancelled' => 'Dibatalkan'];

    public const AUTO_CODE = '/^PB-\d{8}-(\d{4,5})$/';

    protected $fillable = [
        'code', 'vendor_name', 'supplier_id', 'user_id', 'receipt', 'note', 'ppn', 'subtotal', 'tax', 'total', 'status', 'received_at',
    ];

    protected $attributes = ['status' => 'pending'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['ppn' => 'boolean', 'received_at' => 'datetime'];
    }

    /**
     * Next code such as PB-20261223-0001. The number keeps counting up across days, so it never repeats.
     */
    public static function nextCode(): string
    {
        $last = self::query()->where('code', 'like', 'PB-%')->pluck('code')
            ->map(fn (string $code): int => preg_match(self::AUTO_CODE, $code, $match) ? (int) $match[1] : 0)
            ->max();

        return sprintf('PB-%s-%04d', now()->format('Ymd'), $last + 1);
    }

    /**
     * Rules shared by the form and the Excel import.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'vendor_name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'ppn' => ['boolean'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:999999999'],
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
