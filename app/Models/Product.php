<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    /** Products expiring within this many days show up as a reminder. */
    public const EXPIRY_WARNING_DAYS = 30;

    protected $fillable = [
        'code', 'barcode', 'name', 'category_id', 'unit', 'sell_price', 'buy_price', 'min_stock', 'expires_at', 'photo',
    ];

    protected $attributes = ['stock' => 0, 'unit' => 'pcs', 'sell_price' => 0, 'buy_price' => 0, 'min_stock' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")
            ->orWhere('barcode', 'like', "%{$term}%")));
    }

    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->where('min_stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
    }

    #[Scope]
    protected function expiring(Builder $query): void
    {
        $query->where('stock', '>', 0)
            ->whereDate('expires_at', '<=', today()->addDays(self::EXPIRY_WARNING_DAYS));
    }

    /**
     * Next free code such as BRG-00012.
     */
    public static function nextCode(): string
    {
        $next = (int) self::query()->max('id') + 1;

        while (self::query()->where('code', $code = sprintf('BRG-%05d', $next))->orWhere('barcode', $code)->exists()) {
            $next++;
        }

        return $code;
    }
}
