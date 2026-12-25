<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashShift extends Model
{
    protected $fillable = ['user_id', 'opened_at', 'opening_cash', 'closed_at', 'expected_cash', 'closing_cash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public static function openFor(User $user): ?self
    {
        return self::query()->whereBelongsTo($user)->whereNull('closed_at')->latest('id')->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashInDrawer(): int
    {
        return $this->opening_cash + (int) $this->sales()->where('payment_method', 'cash')->sum('total');
    }
}
