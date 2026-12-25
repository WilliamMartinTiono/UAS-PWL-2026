<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const DEFAULTS = [
        'company_name' => 'Toko Saya',
        'company_address' => '',
        'company_phone' => '',
        'company_logo' => null,
        'tax_rate' => '11',
        'pos_tax_enabled' => '1',
        'locale' => 'id',
        'printer_width' => '32',
    ];

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /**
     * @return array<string, string|null>
     */
    public static function values(): array
    {
        return [...self::DEFAULTS, ...self::query()->pluck('value', 'key')->all()];
    }

    public static function read(string $key): ?string
    {
        return self::query()->find($key)?->value ?? self::DEFAULTS[$key] ?? null;
    }

    public static function write(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function taxRate(): float
    {
        return (float) self::read('tax_rate');
    }
}
