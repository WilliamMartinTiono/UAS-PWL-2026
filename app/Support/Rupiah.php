<?php

namespace App\Support;

class Rupiah
{
    public static function format(int|float|null $amount): string
    {
        $amount = (int) round($amount ?? 0);

        return ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    public static function tax(int $amount, float $rate): int
    {
        return (int) round($amount * $rate / 100);
    }
}
